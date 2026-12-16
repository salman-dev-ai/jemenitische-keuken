<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: app/Models/RestaurantSetting.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    نموذج إعدادات المطعم — جدول Singleton (صف واحد فقط).
 *    يوفر accessors للقراءة (vatRate, maxQuantityPerItem) + Cache تلقائي.
 *
 * 🧩 يعتمد على:
 *    - Spatie\Translatable\HasTranslations (لحقل name فقط)
 *    - Illuminate\Support\Facades\Cache
 *
 * 🔐 الأمان:
 *    - Cache يُبطَّل تلقائياً عند أي saved/deleted.
 *    - لا يوفر métodos لإنشاء صفوف إضافية.
 *
 * 📌 طريقة الاستخدام:
 *    $settings = RestaurantSetting::current();
 *    $rate     = RestaurantSetting::vatRate();          // 0.09
 *    $max      = RestaurantSetting::maxQuantityPerItem(); // 50
 *
 * ⚠️ تحذيرات مهمة:
 *    - address غير مترجم (string) — عنوان واحد لجميع اللغات.
 *    - vat_rate يُخزَّن كنسبة مئوية (9.00 = 9%) ويُحوَّل عند القراءة.
 *
 * 🕒 آخر تحديث: 2026-09-24
 * ═══════════════════════════════════════════════════════════════════════════
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Spatie\Translatable\HasTranslations;

class RestaurantSetting extends Model
{
    use HasFactory;
    use HasTranslations;

    // ─────────────────────────────────────────────────────────────
    // 🈯 الحقول القابلة للترجمة
    //    - name / address: بيانات المطعم
    //    - meta_title / meta_description: عنوان ووصف السيو لكل لغة
    // ─────────────────────────────────────────────────────────────
    public array $translatable = ['name', 'address', 'meta_title', 'meta_description'];

    // ─────────────────────────────────────────────────────────────
    // 📝 الحقول القابلة للتعيين الجماعي
    // ─────────────────────────────────────────────────────────────
    protected $fillable = [
        'name',
        'phone',
        'whatsapp',
        'email',
        'address',
        'city',
        'postal_code',
        'google_maps_link',
        'opening_hours',
        'accepts_reservations',
        'accepts_online_orders',
        'vat_rate',
        'max_quantity_per_item',
        'google_analytics_id',
        'meta_pixel_id',
        // ── حقول السيو (SEO) — تُدار من لوحة التحكم ──
        'meta_title',
        'meta_description',
        'og_image',
        'price_range',
        'serves_cuisine',
        'social_links',
        'latitude',
        'longitude',
        'google_site_verification',
        //  حقول الدفع
        'online_payments_enabled',
        'cash_on_delivery_enabled',
        'paypro_api_key',
        'paypro_webhook_secret',
        'paypro_webhook_id',
        'paypro_connected_at',
    ];

    //  حقول الدفع: مشفّر
    protected $hidden = ['paypro_api_key', 'paypro_webhook_secret'];

    /**
     * 🎭 تحويلات الأنواع.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'accepts_reservations' => 'boolean',
            'accepts_online_orders' => 'boolean',
            'vat_rate' => 'decimal:2',
            'max_quantity_per_item' => 'integer',
            // ── حقول السيو: مصفوفات JSON + إحداثيات عشرية ──
            'serves_cuisine' => 'array',
            'social_links' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            //  حقول الدفع:
            'online_payments_enabled' => 'boolean',
            'cash_on_delivery_enabled' => 'boolean',
            'paypro_api_key' => 'encrypted',
            'paypro_webhook_secret' => 'encrypted',
            'paypro_connected_at' => 'datetime',
        ];
    }

    /** هل الدفع الإلكتروني مفعّل ومضبوط فعلاً؟ */
    public static function canAcceptOnlinePayments(): bool
    {
        $s = static::current();

        return $s->online_payments_enabled
            && filled($s->paypro_api_key)
            && filled($s->paypro_webhook_secret);
    }

    /**
     * 🎬 أحداث النموذج — إبطال Cache تلقائياً عند أي تعديل.
     *
     * نُبطل طبقتين:
     *  1. كاش التخزين (Cache store) — للطلبات القادمة.
     *  2. الـ memo داخل الطلب الحالي (once) — حتى لا يقرأ طلب لوحة التحكم
     *     قيمة قديمة بعد الحفظ (Filament يعيد بناء النموذج في نفس الطلب).
     */
    protected static function booted(): void
    {
        $invalidate = static function (): void {
            Cache::forget('restaurant_settings');
            Once::flush();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * 📥 جلب الصف الوحيد (Singleton) مع Cache دائم + memo داخل الطلب.
     *
     * - `once()` يُخزّن الكائن داخل الطلب الواحد فقط (WeakMap) فلا تُقرأ الإعدادات
     *   من مخزن الكاش أكثر من مرة لكل طلب — دون أي كتابة في قاعدة البيانات.
     * - يُصفَّر تلقائياً بين الطلبات (Octane) والاختبارات (Once::flush في tearDown).
     * - Cache يُبطَّل تلقائياً عند أي تعديل (انظر booted).
     * - يعيد دائماً كائن RestaurantSetting (لا null أبداً).
     */
    public static function current(): self
    {
        return once(function (): self {
            return Cache::rememberForever('restaurant_settings', function (): self {
                // ⚠️ لا نبحث عن id محدد: الصف الأصلي يُنشأ بـ auto-increment (id != 1)،
                //    ولأن id ليس في $fillable كان firstOrCreate يُنشئ صفاً افتراضياً
                //    جديداً في كل مرة يُفرَّغ فيها الكاش → تكرار سجلات لا نهائي.
                return static::query()->orderBy('id')->firstOrCreate(
                    [],
                    [
                        'name' => [
                            'ar' => 'المطبخ اليمني',
                            'en' => 'Yemeni Kitchen',
                            'nl' => 'Jemenitische Keuken',
                        ],
                        'phone' => '+31 20 000 0000',
                        'email' => 'info@example.com',
                        'whatsapp' => '+31612345678',
                        'address' => 'Damrak 45',
                        'city' => 'Amsterdam',
                        'postal_code' => '1012 NK',
                        'vat_rate' => 9.00,
                        'max_quantity_per_item' => 50,
                    ],
                );
            });
        });
    }

    /**
     * 💰 معدّل الضريبة (BTW) — كنسبة عشرية.
     *
     * مثال: 9.00 في DB → 0.09
     */
    public static function vatRate(): float
    {
        return round(((float) static::current()->vat_rate) / 100, 4);
    }

    /**
     * 🔢 الحد الأقصى للكمية لكل طبق.
     */
    public static function maxQuantityPerItem(): int
    {
        return (int) static::current()->max_quantity_per_item;
    }

    /**
     * 🏷️ الاسم حسب اللغة الحالية.
     *
     * - يعتمد على Spatie Translatable.
     * - Fallback: العربية → الإنجليزية.
     */
    public function getLocalizedNameAttribute(): string
    {
        $locale = app()->getLocale();

        return $this->getTranslation('name', $locale)
            ?: $this->getTranslation('name', 'ar')
            ?: $this->getTranslation('name', 'en')
            ?: '';
    }
}
