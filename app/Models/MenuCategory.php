<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class MenuCategory extends Model
{
    use FlushesPublicCache, HasFactory, HasTranslations;

    public array $translatable = [
        'name',
        'description',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image_path',
        'sort_order',
        'is_available',
        'is_drinks_category',

    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_available' => 'boolean',
            'is_drinks_category' => 'boolean',
        ];
    }

    /**   نطاق تصنيفات المشروبات */
    public function scopeDrinks(Builder $query): Builder
    {
        return $query->where('is_drinks_category', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_category_id');
    }

    public function getLocalizedNameAttribute(): string
    {
        return $this->resolveLocalizedValue('name') ?? '—';
    }

    public function getLocalizedDescriptionAttribute(): ?string
    {
        return $this->resolveLocalizedValue('description');
    }

    /**
     * Resolve a translatable attribute (name/description) for the active locale,
     * falling back to English. Tolerates values stored as a nested translations
     * map (e.g. {"ar":..,"en":..,"nl":..}) instead of a plain string.
     */
    private function resolveLocalizedValue(string $key): ?string
    {
        $translations = $this->getTranslations($key);

        foreach ([app()->getLocale(), 'en'] as $locale) {
            $value = $translations[$locale] ?? null;

            if (is_array($value)) {
                $value = $value[$locale] ?? $value['en'] ?? null;
            }

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * مفاتيح كاش الواجهة المتأثّرة بتعديل القسم.
     *
     * @return array<int, string>
     */
    public function publicCacheKeys(): array
    {
        return [PublicCache::MENU_CATEGORIES];
    }
}
