<?php

use App\Models\MenuCategory;

test('renders the category name and description of the active locale', function () {
    MenuCategory::factory()->create([
        'is_available' => true,
        'name' => [
            'ar' => 'مقبلات الشرق',
            'en' => 'Oriental Starters',
            'nl' => 'Oosterse voorgerechten',
        ],
        'description' => [
            'ar' => 'طبق افتتاحي شرقي مميز.',
            'en' => 'A distinctive oriental starter.',
            'nl' => 'Een bijzonder Oosters voorgerecht.',
        ],
    ]);

    $expected = [
        'ar' => ['مقبلات الشرق', 'طبق افتتاحي شرقي مميز.'],
        'en' => ['Oriental Starters', 'A distinctive oriental starter.'],
        'nl' => ['Oosterse voorgerechten', 'Een bijzonder Oosters voorgerecht.'],
    ];

    foreach ($expected as $locale => [$name, $description]) {
        $this->get('/'.$locale)
            ->assertOk()
            ->assertSee($name, false)
            ->assertSee($description, false)
            ->assertDontSee('غير محدد', false);
    }
});

test('hides the description instead of showing a placeholder when it is missing', function () {
    MenuCategory::factory()->create([
        'is_available' => true,
        'name' => [
            'ar' => 'قسم بلا وصف',
            'en' => 'Category without description',
            'nl' => 'Categorie zonder beschrijving',
        ],
        'description' => [
            'ar' => null,
            'en' => null,
            'nl' => null,
        ],
    ]);

    foreach (['ar', 'en', 'nl'] as $locale) {
        $this->get('/'.$locale)
            ->assertOk()
            ->assertDontSee('غير محدد', false);
    }
});

test('resolves a category name stored as a nested translations map under the locale key', function () {
    // بعض الأقسام خزّنت قيمة اللغة كخريطة ترجمات متداخلة (ar/en/nl) بدل نص مباشر.
    MenuCategory::factory()->create([
        'is_available' => true,
        'name' => [
            'ar' => 'قسم متداخل',
            'en' => [
                'ar' => 'قسم متداخل',
                'en' => 'Nested English Name',
                'nl' => 'Geneste naam',
            ],
            'nl' => 'Geneste naam',
        ],
        'description' => [
            'ar' => null,
            'en' => null,
            'nl' => null,
        ],
    ]);

    $expected = [
        'ar' => 'قسم متداخل',
        'en' => 'Nested English Name',
        'nl' => 'Geneste naam',
    ];

    foreach ($expected as $locale => $name) {
        $this->get('/'.$locale)
            ->assertOk()
            ->assertSee($name, false);
    }
});
