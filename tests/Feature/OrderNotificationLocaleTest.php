<?php

use App\Models\MenuItem;
use App\Models\Order;
use App\Services\OrderNotificationService;
use App\Services\OrderService;

/**
 * اختبارات الإشعارات متعددة اللغات الموجّهة للعميل.
 *
 * تُثبت أن:
 *   1) لغة الموقع النشطة تُلتقط وتُحفظ في الطلب وقت الإنشاء.
 *   2) تُستخدم لغة الطلب المحفوظة لبناء إشعارَي وقت التجهيز والجاهزية.
 *   3) تبقى لغة الطلب ثابتة حتى بعد تغيير لغة الموقع لاحقاً.
 */

/** محرف توجيه RTL — يُسبق الرسائل العربية فقط. */
const RTL_DIRECTION_MARK = "\u{200F}";

/**
 * استخراج نص الرسالة من رابط wa.me بعد فك ترميزه.
 */
function notificationTextFrom(?string $url): string
{
    expect($url)->not->toBeNull();

    return urldecode(substr($url, strpos($url, 'text=') + 5));
}

// ══════════════════════════════════════════════════════════════
// 1) التقاط لغة الطلب وحفظها + الإشعار بلغتها
// ══════════════════════════════════════════════════════════════

test('يلتقط لغة الموقع النشطة ويحفظها في الطلب ثم يبني الإشعارات بلغتها', function (
    string $locale,
    string $expectedPrep,
    string $expectedReady,
) {
    $item = MenuItem::factory()->create(['price' => 10, 'is_available' => true]);

    app()->setLocale($locale);

    $order = app(OrderService::class)->createOrder([
        'type' => 'pickup',
        'customer_name' => 'Test Customer',
        'customer_phone' => '0771924870',
        'customer_email' => 'test@example.com',
        'payment_method' => 'cash',
    ], [
        ['menu_item_id' => $item->id, 'quantity' => 1],
    ]);

    // اللغة محفوظة في صف الطلب بلغة الموقع النشطة.
    expect($order->fresh()->locale)->toBe($locale);

    $order->forceFill([
        'prep_minutes' => 30,
        'estimated_ready_at' => now()->setTime(14, 35),
    ]);

    $service = app(OrderNotificationService::class);

    expect($service->message($order, OrderNotificationService::EVENT_PREP_TIME))->toContain($expectedPrep);
    expect($service->message($order, OrderNotificationService::EVENT_READY))->toContain($expectedReady);
})->with([
    'العربية' => [
        'ar',
        'مرحباً! تم تحديد الوقت المتوقع لتجهيز طلبك: 30 دقيقة (الساعة 14:35).',
        'مرحباً! طلبك أصبح جاهزاً الآن. يمكنك استلامه. شكراً لاختيارك مطعمنا.',
    ],
    'English' => [
        'en',
        'Hello! The estimated preparation time for your order is 30 minutes (around 14:35).',
        'Hello! Your order is now ready. You can collect it. Thank you for choosing our restaurant.',
    ],
    'Nederlands' => [
        'nl',
        'Hallo! De geschatte bereidingstijd van uw bestelling is 30 minuten (rond 14:35).',
        'Hallo! Uw bestelling is nu klaar. U kunt deze ophalen. Bedankt dat u voor ons restaurant heeft gekozen.',
    ],
]);

// ══════════════════════════════════════════════════════════════
// 2) ثبات لغة الطلب مقابل تغيير لغة الموقع
// ══════════════════════════════════════════════════════════════

test('يحتفظ بلغة الطلب الأصلية واستعمالها في الإشعار بعد تغيير لغة الموقع', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'en',
        'prep_minutes' => 30,
    ]);

    // تغيير لغة الموقع بعد إنشاء الطلب (محاكاة عميل بدّل اللغة لاحقاً).
    app()->setLocale('ar');

    $message = app(OrderNotificationService::class)
        ->message($order, OrderNotificationService::EVENT_PREP_TIME);

    expect($order->fresh()->locale)->toBe('en');
    expect($message)->toContain('Hello! The estimated preparation time for your order is 30 minutes.');
    expect($message)->not->toStartWith(RTL_DIRECTION_MARK);
});

// ══════════════════════════════════════════════════════════════
// 3) اللغة الافتراضية عند غياب اللغة أو عدم دعمها
// ══════════════════════════════════════════════════════════════

test('يستخدم اللغة الافتراضية من الإعدادات عند غياب لغة الطلب أو عدم دعمها', function () {
    $default = config('locales.default');
    $service = app(OrderNotificationService::class);

    expect($service->resolveLocaleFor(null))->toBe($default);
    expect($service->resolveLocaleFor('fr'))->toBe($default);
    expect($service->resolveLocaleFor('en'))->toBe('en');

    $order = Order::factory()->create(['customer_phone' => '0771924870', 'locale' => null]);

    expect($service->localeFor($order))->toBe($default);
});

// ══════════════════════════════════════════════════════════════
// 4) RTL/LTR
// ══════════════════════════════════════════════════════════════

test('يضيف علامة اتجاه RTL للمراسلات العربية دون الإنجليزية والهولندية', function () {
    $service = app(OrderNotificationService::class);

    $ar = Order::factory()->create(['customer_phone' => '0771924870', 'locale' => 'ar', 'ready_at' => now()]);
    $en = Order::factory()->create(['customer_phone' => '0771924870', 'locale' => 'en', 'ready_at' => now()]);
    $nl = Order::factory()->create(['customer_phone' => '0771924870', 'locale' => 'nl', 'ready_at' => now()]);

    expect($service->message($ar, OrderNotificationService::EVENT_READY))->toStartWith(RTL_DIRECTION_MARK);
    expect($service->message($en, OrderNotificationService::EVENT_READY))->not->toStartWith(RTL_DIRECTION_MARK);
    expect($service->message($nl, OrderNotificationService::EVENT_READY))->not->toStartWith(RTL_DIRECTION_MARK);

    expect($service->directionFor('ar'))->toBe('rtl');
    expect($service->directionFor('en'))->toBe('ltr');
    expect($service->directionFor('nl'))->toBe('ltr');
});

// ══════════════════════════════════════════════════════════════
// 5) حمولة الإشعار (رابط الإرسال بلغة الطلب)
// ══════════════════════════════════════════════════════════════

test('يبني رابط الإرسال بلغة الطلب لكل اللغات الثلاث', function () {
    $expected = [
        'ar' => 'مرحباً! طلبك أصبح جاهزاً الآن. يمكنك استلامه.',
        'en' => 'Hello! Your order is now ready. You can collect it.',
        'nl' => 'Hallo! Uw bestelling is nu klaar. U kunt deze ophalen.',
    ];

    foreach ($expected as $locale => $expectedText) {
        $order = Order::factory()->create([
            'customer_phone' => '0771924870',
            'locale' => $locale,
            'ready_at' => now(),
        ]);

        $payload = app(OrderNotificationService::class)
            ->notificationPayload($order, OrderNotificationService::EVENT_READY, 'ar');

        expect($payload)->not->toBeNull();
        expect(notificationTextFrom($payload['url']))->toContain($expectedText);
    }
});

test('لا يبني حمولة إشعار عند غياب رقم هاتف صالح للعميل', function () {
    $order = Order::factory()->create(['customer_phone' => '   ', 'locale' => 'en']);

    expect(app(OrderNotificationService::class)
        ->notificationPayload($order, OrderNotificationService::EVENT_READY, 'ar'))->toBeNull();
});

// ══════════════════════════════════════════════════════════════
// 6) تحديث وقت التجهيز + منع التكرار
// ══════════════════════════════════════════════════════════════

test('يُرسل إشعاراً محدّثاً عند تغيير وقت التجهيز بلغة الطلب', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'nl',
        'prep_minutes' => 30,
    ]);

    $service = app(OrderNotificationService::class);

    expect($service->shouldNotify($order, OrderNotificationService::EVENT_PREP_TIME))->toBeTrue();
    expect($service->message($order, OrderNotificationService::EVENT_PREP_TIME))->toContain('30 minuten');

    $order->update(['prep_minutes' => 60]);

    // تغيير القيمة = إشعار جديد مسموح.
    expect($service->shouldNotify($order, OrderNotificationService::EVENT_PREP_TIME))->toBeTrue();
    expect($service->message($order, OrderNotificationService::EVENT_PREP_TIME))->toContain('60 minuten');
});

test('يمنع تكرار الإشعار لنفس الحدث ونفس القيمة', function () {
    $order = Order::factory()->create([
        'customer_phone' => '0771924870',
        'locale' => 'en',
        'prep_minutes' => 30,
    ]);

    $service = app(OrderNotificationService::class);

    expect($service->shouldNotify($order, OrderNotificationService::EVENT_PREP_TIME))->toBeTrue();
    expect($service->shouldNotify($order, OrderNotificationService::EVENT_PREP_TIME))->toBeFalse();

    // حدث مختلف (الجاهزية) لا يتأثر ببوابة وقت التجهيز.
    expect($service->shouldNotify($order, OrderNotificationService::EVENT_READY))->toBeTrue();
});
