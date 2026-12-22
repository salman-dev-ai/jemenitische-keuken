<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderNotificationService;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * إنشاء مدير بصلاحية super_admin لاستخدامه في اختبارات لوحة التحكم.
 */
function prepActingAsAdmin(): User
{
    Role::findOrCreate('super_admin');

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    return $admin;
}

/**
 * استخراج نص الرسالة من رابط wa.me بعد فك ترميزه.
 */
function prepWhatsAppMessageFrom(?string $url): string
{
    expect($url)->not->toBeNull();

    $text = substr($url, strpos($url, 'text=') + 5);

    return urldecode($text);
}

test('يحفظ وقت التجهيز 30 دقيقة ويحسب وقت الجاهزية المتوقع', function () {
    $admin = prepActingAsAdmin();

    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'ar',
    ]);

    Livewire::actingAs($admin)
        ->test(ListOrders::class)
        ->callTableAction('set_prep_time', $order, data: ['preset' => '30'])
        ->assertHasNoTableActionErrors();

    $order->refresh();

    expect($order->prep_minutes)->toBe(30);
    expect($order->estimated_ready_at)->not->toBeNull();
    expect($order->estimated_ready_at->greaterThan(now()->addMinutes(29)))->toBeTrue();
});

test('يحفظ وقت تجهيز مخصص بالدقائق', function () {
    $admin = prepActingAsAdmin();

    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'nl',
    ]);

    Livewire::actingAs($admin)
        ->test(ListOrders::class)
        ->callTableAction('set_prep_time', $order, data: ['preset' => 'custom', 'custom_minutes' => 45])
        ->assertHasNoTableActionErrors();

    expect($order->refresh()->prep_minutes)->toBe(45);
});

test('يُعلِّم الطلب كجاهز عند تنفيذ Mark as Ready', function () {
    $admin = prepActingAsAdmin();

    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'ar',
        'status' => OrderStatus::PROCESSING,
        'prep_minutes' => 30,
        'estimated_ready_at' => now()->addMinutes(30),
    ]);

    Livewire::actingAs($admin)
        ->test(ListOrders::class)
        ->callTableAction('mark_as_ready', $order)
        ->assertHasNoTableActionErrors();

    $order->refresh();

    expect($order->ready_at)->not->toBeNull();
    expect($order->isReady())->toBeTrue();
});

test('لا يُعلَّم الطلب كجاهز تلقائياً بمجرد انتهاء الوقت التقديري', function () {
    $order = Order::factory()->create([
        'status' => OrderStatus::PROCESSING,
        'prep_minutes' => 30,
        'estimated_ready_at' => now()->subMinutes(10),
    ]);

    expect($order->fresh()->ready_at)->toBeNull();
    expect($order->fresh()->isReady())->toBeFalse();
});

test('يبني رسالة وقت التجهيز بلغة العميل', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'en',
        'prep_minutes' => 30,
    ]);

    $message = app(OrderNotificationService::class)
        ->message($order, OrderNotificationService::EVENT_PREP_TIME);

    expect($message)
        ->toContain('Hello! The estimated preparation time for your order is 30 minutes.')
        ->toContain('We will notify you as soon as your order is ready.')
        ->toContain('Thank you for ordering from our restaurant.');
});

test('يبني رسالة الجاهزية بلغة العميل', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'nl',
        'ready_at' => now(),
    ]);

    $message = app(OrderNotificationService::class)
        ->message($order, OrderNotificationService::EVENT_READY);

    expect($message)
        ->toContain('Hallo! Uw bestelling is nu klaar.')
        ->toContain('U kunt deze ophalen.');
});

test('يبني رابط واتساب برقم يمني دولي لرسالة وقت التجهيز', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'en',
        'prep_minutes' => 60,
    ]);

    $url = app(OrderNotificationService::class)
        ->whatsAppUrl($order, OrderNotificationService::EVENT_PREP_TIME);

    expect($url)->toStartWith('https://wa.me/967771924870?text=');
    expect(prepWhatsAppMessageFrom($url))->toContain('is 60 minutes.');
});

test('يُرجع null لرابط وقت التجهيز عند رقم غير صالح', function () {
    $order = Order::factory()->create([
        'customer_phone' => '   ',
        'locale' => 'en',
    ]);

    expect(app(OrderNotificationService::class)
        ->whatsAppUrl($order, OrderNotificationService::EVENT_PREP_TIME))->toBeNull();
});
