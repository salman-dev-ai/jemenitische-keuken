<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * كاش الواجهة العامة (الصفحة الرئيسية + القائمة + المعرض + العروض).
 *
 * - كل مفتاح يتضمّن اللغة الحالية (ar/en/nl) لأن المخرجات تُبنى حسب لغة الزائر.
 * - الإبطال يتم تلقائياً عند أي تعديل من لوحة التحكم عبر نموذج Eloquent
 *   (انظر الموديلات التي تستخدم App\Models\Concerns\FlushesPublicCache)،
 *   بلا أي كتابة في قاعدة البيانات.
 * - المدة الزمنية شبكة أمان فقط؛ التعديل يُبطل الكاش فوراً.
 */
final class PublicCache
{
    /** المدة الافتراضية بالثواني للبيانات التي تُبطَّل عند التعديل. */
    public const TTL = 3600;

    /** العروض متغيّرة زمنياً (starts_at/ends_at) → مدة أقصر. */
    public const OFFERS_TTL = 300;

    public const SLIDERS = 'public.sliders';

    public const ORDER_OPTIONS = 'public.order-options';

    public const MENU_CATEGORIES = 'public.menu-categories';

    public const FEATURED_DISHES = 'public.featured-dishes';

    public const OFFERS = 'public.offers';

    public const GALLERY = 'public.gallery';

    /**
     * جلب القيمة من الكاش أو توليدها وحفظها (بمفتاح يتضمّن اللغة).
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback, ?int $ttl = null): mixed
    {
        return Cache::remember(
            $key.'.'.app()->getLocale(),
            $ttl ?? self::TTL,
            $callback,
        );
    }

    /**
     * إبطال مفتاح واحد أو أكثر لكل اللغات المدعومة.
     *
     * @param  string|array<int, string>  $keys
     */
    public static function forget(string|array $keys): void
    {
        foreach ((array) $keys as $key) {
            foreach (self::locales() as $locale) {
                Cache::forget($key.'.'.$locale);
            }
        }
    }

    /**
     * اللغات المدعومة (نفس المصدر المستخدم في المسارات و hreflang).
     *
     * @return array<int, string>
     */
    private static function locales(): array
    {
        $supported = config('locales.supported', ['nl', 'en', 'ar']);

        return is_array($supported) && $supported !== []
            ? array_values($supported)
            : ['nl', 'en', 'ar'];
    }
}
