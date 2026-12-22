<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: app/Services/OrderNotificationService.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    مركز واحد لكل نصوص إشعارات العميل الخاصة بالطلبات (وقت التجهيز والجاهزية):
 *    اختيار اللغة، صياغة النص، اتجاه الكتابة، وبناء رابط الإرسال.
 *
 * 🌐 مصدر اللغة:
 *    عمود orders.locale (لغة العميل وقت الطلب). لا تُستخدم لغة لوحة التحكم
 *    ولا اللغة الافتراضية للسيرفر. وإن كانت اللغة غير محفوظة أو غير مدعومة
 *    يُستخدم fallback من الإعدادات: config('locales.default').
 *
 * 📡 قناة الإرسال:
 *    لا يوجد تكامل واتساب صادر آلي في المشروع. القناة الحالية هي رابط wa.me
 *    يُعرض للمدير في لوحة التحكم (Filament) ليؤكّد الإرسال بنقرة واحدة.
 *    لذلك لا تُرسل الرسالة تلقائياً إلى العميل، بل يُجهَّز رابط إرسالها.
 *
 * 🔁 منع التكرار:
 *    shouldNotify() يسجّل بصمة (الطلب + الحدث + قيمته) في الكاش، فلا يُصدر
 *    إشعار مكرّر من نقرات متكررة أو أحداث مكرّرة خلال نافذة زمنية قصيرة.
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;

final class OrderNotificationService
{
    /** ⏱️ حدث تعيين/تعديل وقت التجهيز المتوقع. */
    public const EVENT_PREP_TIME = 'prep_time';

    /** ✅ حدث تعليم الطلب كجاهز فعلياً. */
    public const EVENT_READY = 'ready';

    /** اللغات ذات الاتجاه من اليمين إلى اليسار. */
    private const RTL_LOCALES = ['ar'];

    /** مدة منع تكرار الإشعار نفسه (بالثواني). */
    private const DUPLICATE_WINDOW_SECONDS = 120;

    /** محرف توجيه RTL — يضمن عرض النص العربي بشكل صحيح عند بدايته بعلامة ترقيم. */
    private const RTL_MARK = "\u{200F}";

    // ══════════════════════════════════════════════════════════════
    // 🌐 اللغة والاتجاه
    // ══════════════════════════════════════════════════════════════

    /**
     * 🌐 لغة إشعار العميل الخاصة بالطلب.
     */
    public function localeFor(Order $order): string
    {
        return $this->resolveLocaleFor($order->locale);
    }

    /**
     * 🌐 تُقبل اللغة إن كانت مدعومة، وإلا فاللغة الافتراضية من الإعدادات.
     */
    public function resolveLocaleFor(?string $locale): string
    {
        $supported = (array) config('locales.supported', ['nl', 'en', 'ar']);

        if (is_string($locale) && in_array($locale, $supported, true)) {
            return $locale;
        }

        return (string) config('locales.default', 'nl');
    }

    /**
     * 🧭 اتجاه كتابة اللغة: rtl للعربية، و ltr لغيرها.
     */
    public function directionFor(string $locale): string
    {
        return in_array($locale, self::RTL_LOCALES, true) ? 'rtl' : 'ltr';
    }

    // ══════════════════════════════════════════════════════════════
    // ✉️ بناء الرسالة
    // ══════════════════════════════════════════════════════════════

    /**
     * ✉️ نص إشعار العميل بلغة الطلب.
     *
     * @param  string  $event  أحد الثابتين EVENT_PREP_TIME أو EVENT_READY
     */
    public function message(Order $order, string $event): string
    {
        $locale = $this->localeFor($order);

        $message = match ($event) {
            self::EVENT_PREP_TIME => __('order_notifications.prep_time', [
                'estimated_time' => $this->estimatedTimeText($order, $locale),
            ], $locale),
            self::EVENT_READY => __('order_notifications.ready', [], $locale),
        };

        return $this->applyDirection($message, $locale);
    }

    /**
     * 🕒 صيغة محلية للوقت المقدّر، مثل: "30 دقيقة (الساعة 14:35)".
     */
    public function estimatedTimeText(Order $order, string $locale): string
    {
        $minutes = (int) ($order->prep_minutes ?? 0);
        $clock = $order->estimated_ready_at?->format('H:i');

        if ($minutes > 0 && $clock !== null) {
            return __('order_notifications.estimated_time.minutes_and_clock', [
                'minutes' => $minutes,
                'time' => $clock,
            ], $locale);
        }

        if ($minutes > 0) {
            return __('order_notifications.estimated_time.minutes', [
                'minutes' => $minutes,
            ], $locale);
        }

        if ($clock !== null) {
            return __('order_notifications.estimated_time.clock', ['time' => $clock], $locale);
        }

        return __('order_notifications.estimated_time.unknown', [], $locale);
    }

    // ══════════════════════════════════════════════════════════════
    // 📲 رابط الإرسال
    // ══════════════════════════════════════════════════════════════

    /**
     * 📲 رابط واتساب لرسالة إشعار العميل الخاصة بالحدث.
     *
     * يُرجع null إذا كان رقم هاتف العميل غير صالح.
     */
    public function whatsAppUrl(Order $order, string $event): ?string
    {
        return $this->urlForMessage($order, $this->message($order, $event));
    }

    /**
     * 📲 رابط wa.me جاهز لأي رسالة موجّهة للعميل (يُستخدم أيضاً لرسائل الحالة).
     */
    public function urlForMessage(Order $order, string $message): ?string
    {
        $phone = $this->normalizePhoneToInternational((string) $order->customer_phone);

        if ($phone === '') {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    /**
     * 🔔 حمولة إشعار المدير: عنوان/نص بلغة اللوحة + رابط العميل بلغة الطلب.
     *
     * @return array{title: string, body: string, url: string, direction: string}|null
     */
    public function notificationPayload(Order $order, string $event, string $adminLocale): ?array
    {
        $url = $this->whatsAppUrl($order, $event);

        if ($url === null) {
            return null;
        }

        [$titleKey, $bodyKey] = match ($event) {
            self::EVENT_PREP_TIME => [
                'messages.order_prep.toast_prep_title',
                'messages.order_prep.toast_prep_body',
            ],
            self::EVENT_READY => [
                'messages.order_prep.toast_ready_title',
                'messages.order_prep.toast_ready_body',
            ],
        };

        return [
            'title' => __($titleKey, [], $adminLocale),
            'body' => __($bodyKey, [
                'number' => $order->order_number,
                'minutes' => (int) ($order->prep_minutes ?? 0),
            ], $adminLocale),
            'url' => $url,
            'direction' => $this->directionFor($this->localeFor($order)),
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // 🔁 منع التكرار
    // ══════════════════════════════════════════════════════════════

    /**
     * 🔁 هل يُسمح بإصدار الإشعار الآن؟
     *
     * أول نداء للبصمة نفسها يعيد true ويحجز النافذة، وما بعده خلال النافذة
     * يعيد false. تغيير القيمة (مثلاً 30 دقيقة ← 60 دقيقة) يعطي بصمة جديدة.
     */
    public function shouldNotify(Order $order, string $event): bool
    {
        $key = sprintf(
            'order-notification:%s:%d:%s',
            $event,
            (int) $order->getKey(),
            $this->fingerprint($order, $event),
        );

        return Cache::add($key, true, now()->addSeconds(self::DUPLICATE_WINDOW_SECONDS));
    }

    // ══════════════════════════════════════════════════════════════
    // 🔧 مساعدات داخلية
    // ══════════════════════════════════════════════════════════════

    /**
     * 🧬 بصمة قيمة الحدث الحالية (تغيّر القيمة = إشعار جديد مسموح).
     */
    private function fingerprint(Order $order, string $event): string
    {
        return match ($event) {
            self::EVENT_PREP_TIME => (string) ($order->prep_minutes ?? 'none'),
            self::EVENT_READY => 'ready',
        };
    }

    /**
     * 🧭 إضافة محرف الاتجاه عند لزومه (النصوص العربية).
     */
    private function applyDirection(string $message, string $locale): string
    {
        return $this->directionFor($locale) === 'rtl'
            ? self::RTL_MARK.$message
            : $message;
    }

    /**
     * 📞 تحويل رقم الهاتف إلى صيغة دولية (بدون +) صالحة لرابط wa.me.
     */
    private function normalizePhoneToInternational(string $phone): string
    {
        $digits = (string) preg_replace('/\D+/', '', trim($phone));

        if ($digits === '') {
            return '';
        }

        // صيغة دولية مكتوبة بـ 00
        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        // رقم يمني محلي: 7XXXXXXXX أو 07XXXXXXXX → 9677XXXXXXXX
        if (preg_match('/^0?7\d{8}$/', $digits) === 1) {
            return '967'.ltrim($digits, '0');
        }

        // أي رقم آخر يُترك كما هو (يُفترض أنه يبدأ بمفتاح الدولة)
        return $digits;
    }
}
