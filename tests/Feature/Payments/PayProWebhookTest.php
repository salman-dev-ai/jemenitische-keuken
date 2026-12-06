<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantSetting;
use App\Models\WebhookEvent;
use App\Services\Payments\PayProService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Support\FakePayProClient;
use Tests\Support\FakePayProRemotePayment;
use Tests\Support\FakePayProService;

require_once __DIR__.'/../../Support/FakePayPro.php';

// احذف السطر التالي إن كان tests/Pest.php يطبّق RefreshDatabase على مجلد Feature
uses(RefreshDatabase::class);

const WH_SECRET = 'whsec_test_secret';

function whMakeOrderWithPayment(int $amount = 1500): array
{
    $order = Order::create([
        'order_number' => 'ORD-TEST-'.uniqid(),
        'customer_name' => 'Test Customer',
        'customer_phone' => '0612345678',
        'type' => 'pickup',
        'status' => OrderStatus::PENDING,
        'subtotal' => 13.76,
        'tax' => 1.24,
        'total' => $amount / 100,
        'payment_status' => 'unpaid',
        'payment_method' => 'online',
    ]);

    $payment = $order->payments()->create([
        'provider' => 'paypro',
        'provider_payment_id' => 'PP'.strtoupper(uniqid()),
        'amount' => $amount,
        'currency' => 'EUR',
        'status' => PaymentAttemptStatus::PENDING,
        'checkout_url' => 'https://example.test/checkout',
    ]);

    return [$order, $payment];
}

/** @param array<string, mixed> $event */
function whPost(array $event, ?int $timestamp = null, ?string $signature = null, string $secret = WH_SECRET)
{
    $body = json_encode($event);
    $timestamp ??= time();
    $signature ??= hash_hmac('sha256', $timestamp.'.'.$body, $secret);

    return test()->call('POST', route('webhooks.paypro'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_PAYPRO_SIGNATURE' => $signature,
        'HTTP_PAYPRO_TIMESTAMP' => (string) $timestamp,
    ], $body);
}

function whEvent(string $eventId, string $paymentId, string $type = 'payment.paid'): array
{
    return [
        'id' => $eventId,
        'type' => 'event',
        'event_type' => $type,
        'created_at' => '2026-11-23T10:00:00Z',
        'payload' => ['id' => $paymentId, 'type' => 'payment', 'state' => 'paid'],
    ];
}

function whUseFake(FakePayProRemotePayment $remote): FakePayProClient
{
    $fake = new FakePayProClient($remote);
    app()->instance(PayProService::class, new FakePayProService($fake));

    return $fake;
}

beforeEach(function () {
    RestaurantSetting::current()->update([
        'paypro_api_key' => 'pp_test_key',
        'paypro_webhook_secret' => WH_SECRET,
    ]);
});

it('rejects a webhook with an invalid signature', function () {
    [, $payment] = whMakeOrderWithPayment();
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id));

    whPost(whEvent('EV1', $payment->provider_payment_id), signature: 'not-a-valid-signature')
        ->assertStatus(400);

    expect(WebhookEvent::count())->toBe(0)
        ->and($payment->fresh()->status)->toBe(PaymentAttemptStatus::PENDING);
});

it('rejects a webhook signed with a different secret', function () {
    [, $payment] = whMakeOrderWithPayment();
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id));

    whPost(whEvent('EV2', $payment->provider_payment_id), secret: 'someone_elses_secret')
        ->assertStatus(400);

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::PENDING);
});

it('rejects a webhook with an old timestamp (replay protection)', function () {
    [, $payment] = whMakeOrderWithPayment();
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id));

    whPost(whEvent('EV3', $payment->provider_payment_id), timestamp: time() - 3600)
        ->assertStatus(400);

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::PENDING);
});

it('returns 503 when the restaurant has no webhook secret configured', function () {
    RestaurantSetting::current()->update(['paypro_webhook_secret' => null]);

    whPost(['id' => 'EV4', 'event_type' => 'payment.paid', 'payload' => ['id' => 'PPX']])
        ->assertStatus(503);
});

it('marks payment and order as paid on a valid payment.paid event', function () {
    Event::fake([OrderPaid::class]);
    [$order, $payment] = whMakeOrderWithPayment();
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id, state: 'paid', amount: 1500));

    whPost(whEvent('EV5', $payment->provider_payment_id))->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::PAID)
        ->and($payment->fresh()->paid_at)->not->toBeNull()
        ->and($payment->fresh()->pay_method)->toBe('ideal')
        ->and($order->fresh()->payment_status)->toBe('paid')
        ->and(WebhookEvent::where('event_id', 'EV5')->first()->processed_at)->not->toBeNull();

    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

it('processes a duplicate event only once', function () {
    Event::fake([OrderPaid::class]);
    [, $payment] = whMakeOrderWithPayment();
    $fake = whUseFake(new FakePayProRemotePayment($payment->provider_payment_id));

    $event = whEvent('EV6', $payment->provider_payment_id);

    whPost($event)->assertOk();
    whPost($event)->assertOk();

    expect(WebhookEvent::where('event_id', 'EV6')->count())->toBe(1)
        ->and($fake->getCalls)->toBe(1);

    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

it('does not downgrade an already paid payment when a stale event arrives', function () {
    Event::fake([OrderPaid::class]);
    [$order, $payment] = whMakeOrderWithPayment();
    $payment->update(['status' => PaymentAttemptStatus::PAID, 'paid_at' => now()]);
    $order->update(['payment_status' => 'paid']);

    // PayPro يردّ بحالة أقدم (open) بسبب وصول الأحداث بترتيب خاطئ
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id, state: 'open', paid_at: null));

    whPost(whEvent('EV7', $payment->provider_payment_id, 'payment.created'))->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::PAID)
        ->and($order->fresh()->payment_status)->toBe('paid');

    Event::assertNotDispatched(OrderPaid::class);
});

it('refuses to mark as paid when the amount differs from what we charged', function () {
    Event::fake([OrderPaid::class]);
    [$order, $payment] = whMakeOrderWithPayment(1500);
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id, state: 'paid', amount: 100));

    whPost(whEvent('EV8', $payment->provider_payment_id))->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::PENDING)
        ->and($payment->fresh()->failure_reason)->toBe('amount_mismatch')
        ->and($order->fresh()->payment_status)->toBe('unpaid');

    Event::assertNotDispatched(OrderPaid::class);
});

it('marks the order as failed when the payment fails', function () {
    Event::fake([OrderPaid::class]);
    [$order, $payment] = whMakeOrderWithPayment();
    whUseFake(new FakePayProRemotePayment($payment->provider_payment_id, state: 'failed', paid_at: null));

    whPost(whEvent('EV9', $payment->provider_payment_id, 'payment.failed'))->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentAttemptStatus::FAILED)
        ->and($order->fresh()->payment_status)->toBe('failed');

    Event::assertNotDispatched(OrderPaid::class);
});

it('ignores events for payments that do not exist locally', function () {
    whUseFake(new FakePayProRemotePayment('PPUNKNOWN'));

    whPost(whEvent('EV10', 'PPUNKNOWN'))->assertOk();

    expect(Payment::count())->toBe(0);
});