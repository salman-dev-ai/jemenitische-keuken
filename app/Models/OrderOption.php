<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderOption extends Model
{
    use FlushesPublicCache;

    protected $fillable = [
        'image',
        'title',
        'description',
        'icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * فلتر محلي (Scope) لجلب الخيارات النشطة فقط
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * مفاتيح كاش الواجهة المتأثّرة بتعديل خيار الطلب.
     *
     * @return array<int, string>
     */
    public function publicCacheKeys(): array
    {
        return [PublicCache::ORDER_OPTIONS];
    }
}
