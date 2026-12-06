<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Services\Payments\PayProService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakePayProClient;
use Tests\Support\FakePayProRemotePayment;
use Tests\Support\FakePayProService;

require_once __DIR__.'/../../Support/FakePayPro.php';

// احذف السطر التالي إن كان tests/Pest.php يطبّق RefreshDatabase على مجلد Feature
uses(RefreshDatabase::class);

function svcPaidPayment(int $amount = 1500)
{
    $order = Order::create([
        'order_number' => 'ORD-SVC-'.uniqid(),
        'customer_name' => 'Test Customer',
        'customer_phone' => '0612345678',
        'type' => 'pickup',
        'status' => OrderStatus::PENDING,
        'subtotal' => 13.76,
        'tax' => 1.24,
        'total' => $amount / 100,
        'payment_status' => 'paid',
        'payment_method' => 'online',
    ]);

    return $order->payments()->create([
        'provider' => 'paypro',
        'provider_payment_id' => 'PP'.strtoupper(uniqid()),
        'amount' => $amount,
        'currency' => 'EUR',
        'status' => PaymentAttemptStatus::PAID,
        'paid_at' => now(),
    ]);
}

function svcFake(string $paymentId): array
{
    $remote = new FakePayProRemotePayment($paymentId);
    $fake = new FakePayProClient($remote);

    return [new FakePayProService($fake), $remote];
}

it('maps PayPro states safely: only paid/completed count as paid', function () {
    expect(PaymentAttemptStatus::fromProviderState('paid'))->toBe(PaymentAttemptStatus::PAID)
        ->and(PaymentAttemptStatus::fromProviderState('completed'))->toBe(PaymentAttemptStatus::PAID)
        ->and(PaymentAttemptStatus::fromProviderState('open'))->toBe(PaymentAttemptStatus::PENDING)
        ->and(PaymentAttemptStatus::fromProviderState('initialized'))->toBe(PaymentAttemptStatus::PENDING)
        ->and(PaymentAttemptStatus::fromProviderState('something-new'))->toBe(PaymentAttemptStatus::PENDING)
        ->and(PaymentAttemptStatus::fromProviderState(null))->toBe(PaymentAttemptStatus::PENDING);
});

it('creates a partial refund and tracks the refunded amount', function () {
    $payment = svcPaidPayment(1500);
    [$service, $remote] = svcFake($payment->provider_payment_id);

    $refund = $service->refund($payment, 500, 'Customer request', null, null);

    expect($refund->amount)->toBe(500)
        ->and($refund->provider_refund_id)->toBe('RF1')
        ->and($payment->fresh()->refunded_amount)->toBe(500)
        ->and($payment->fresh()->refundableAmount())->toBe(1000)
        ->and($remote->refundCalls)->toHaveCount(1)
        ->and($remote->refundCalls[0]['amount'])->toBe(500);
});

it('refuses to refund more than the remaining amount', function () {
    $payment = svcPaidPayment(1500);
    [$service, $remote] = svcFake($payment->provider_payment_id);

    $service->refund($payment, 1000);

    expect(fn () => $service->refund($payment, 600))->toThrow(PaymentException::class);
    expect($remote->refundCalls)->toHaveCount(1)
        ->and($payment->fresh()->refunded_amount)->toBe(1000);
});

it('refuses to refund a payment that is not paid', function () {
    $payment = svcPaidPayment(1500);
    $payment->update(['status' => PaymentAttemptStatus::PENDING]);
    [$service, $remote] = svcFake($payment->provider_payment_id);

    expect(fn () => $service->refund($payment, 100))->toThrow(PaymentException::class);
    expect($remote->refundCalls)->toBeEmpty();
});

it('refuses a zero or negative refund amount', function () {
    $payment = svcPaidPayment(1500);
    [$service] = svcFake($payment->provider_payment_id);

    expect(fn () => $service->refund($payment, 0))->toThrow(PaymentException::class);
    expect(fn () => $service->refund($payment, -50))->toThrow(PaymentException::class);
});