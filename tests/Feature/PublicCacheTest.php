<?php

use App\Models\GalleryItem;
use App\Models\Slider;
use App\Support\PublicCache;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Public cache (front-end)
|--------------------------------------------------------------------------
|
| Verifies that the front-end cache keys are locale-aware and that any model
| using the FlushesPublicCache trait invalidates the related keys for every
| supported locale on save / delete / restore — without touching the database.
|
*/

test('it keeps a separate cache entry per locale', function () {
    app()->setLocale('ar');
    expect(PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'ar-value'))->toBe('ar-value');

    app()->setLocale('en');
    expect(PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'en-value'))->toBe('en-value');

    // The Arabic entry is untouched by the English write.
    app()->setLocale('ar');
    expect(PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'changed'))->toBe('ar-value');

    expect(Cache::has('public.sliders.ar'))->toBeTrue()
        ->and(Cache::has('public.sliders.en'))->toBeTrue();
});

test('it runs the generator only once while the entry is cached', function () {
    $calls = 0;
    $generator = function () use (&$calls): string {
        $calls++;

        return 'value';
    };

    PublicCache::remember(PublicCache::SLIDERS, $generator);
    PublicCache::remember(PublicCache::SLIDERS, $generator);

    expect($calls)->toBe(1);
});

test('it invalidates every locale when a model is saved', function () {
    app()->setLocale('ar');
    PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'ar-value');

    app()->setLocale('en');
    PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'en-value');

    Slider::create([
        'image' => 'sliders/test.webp',
        'title' => ['ar' => 'عنوان', 'en' => 'Title', 'nl' => 'Titel'],
        'is_active' => true,
    ]);

    expect(Cache::has('public.sliders.ar'))->toBeFalse()
        ->and(Cache::has('public.sliders.en'))->toBeFalse()
        ->and(Cache::has('public.sliders.nl'))->toBeFalse();
});

test('it invalidates the cache when a model is deleted', function () {
    $slider = Slider::create([
        'image' => 'sliders/test.webp',
        'title' => ['ar' => 'عنوان', 'en' => 'Title', 'nl' => 'Titel'],
        'is_active' => true,
    ]);

    PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'value');
    expect(Cache::has('public.sliders.'.app()->getLocale()))->toBeTrue();

    $slider->delete();

    expect(Cache::has('public.sliders.'.app()->getLocale()))->toBeFalse();
});

test('it invalidates the cache when a soft-deleted model is restored', function () {
    $item = GalleryItem::create([
        'category' => 'mandi',
        'title' => ['ar' => 'صورة', 'en' => 'Photo', 'nl' => 'Foto'],
        'image_path' => 'gallery/test.webp',
        'is_available' => true,
    ]);

    $item->delete();
    PublicCache::remember(PublicCache::GALLERY, fn (): string => 'value');
    expect(Cache::has('public.gallery.'.app()->getLocale()))->toBeTrue();

    $item->restore();

    expect(Cache::has('public.gallery.'.app()->getLocale()))->toBeFalse();
});

test('forget clears multiple keys for every locale', function () {
    PublicCache::remember(PublicCache::SLIDERS, fn (): string => 'a');
    PublicCache::remember(PublicCache::OFFERS, fn (): string => 'b');

    PublicCache::forget([PublicCache::SLIDERS, PublicCache::OFFERS]);

    expect(Cache::has('public.sliders.'.app()->getLocale()))->toBeFalse()
        ->and(Cache::has('public.offers.'.app()->getLocale()))->toBeFalse();
});
