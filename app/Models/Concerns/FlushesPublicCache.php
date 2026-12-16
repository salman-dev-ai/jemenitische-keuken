<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * إبطال كاش الواجهة العامة تلقائياً عند أي تعديل على النموذج.
 *
 * على الموديل تعريف publicCacheKeys() وإرجاع مفاتيح PublicCache التي يتأثّر بها،
 * فيُمسح كاش تلك المفاتيح لكل اللغات عند saved/deleted/restored.
 */
trait FlushesPublicCache
{
    protected static function bootFlushesPublicCache(): void
    {
        $flush = static function (self $model): void {
            PublicCache::forget($model->publicCacheKeys());
        };

        static::saved($flush);
        static::deleted($flush);

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored($flush);
        }
    }

    /**
     * مفاتيح PublicCache المتأثّرة بهذا النموذج.
     *
     * @return array<int, string>
     */
    abstract public function publicCacheKeys(): array;
}
