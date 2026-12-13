<?php

use App\Models\OrderOption;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| اختبارات قسم «خيارات الطلب» في الصفحة الرئيسية
|--------------------------------------------------------------------------
| يتحقق من ظهور القسم عند وجود خيارات مفعّلة، واختفائه كاملاً (مع رأسه)
| عند عدم وجود أي خيار مفعّل.
*/

beforeEach(function () {
    $this->withoutVite();

    // جدول الشرائح (sliders) يُدار خارج المشروع في الإنتاج ولا يملك ملف إنشاء،
    // لذلك ننشئه في بيئة الاختبار حتى تُرسم الصفحة الرئيسية دون فشل.
    if (! Schema::hasTable('sliders')) {
        Schema::create('sliders', function (Blueprint $table): void {
            $table->id();
            $table->string('image')->nullable();
            $table->json('eyebrow')->nullable();
            $table->json('title')->nullable();
            $table->json('subtitle')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
});

it('shows the order options section when at least one option is active', function () {
    OrderOption::create([
        'image' => 'order-options/delivery.webp',
        'title' => ['ar' => 'توصيل سريع', 'nl' => 'Snelle levering', 'en' => 'Fast delivery'],
        'description' => ['ar' => 'وصف مختصر', 'nl' => 'Korte beschrijving', 'en' => 'Short description'],
        'icon' => 'truck',
        'is_active' => true,
    ]);

    $this->get('/ar')
        ->assertOk()
        ->assertSee('خيارات الطلب');
});

it('hides the whole order options section when no option is active', function () {
    OrderOption::create([
        'image' => 'order-options/delivery.webp',
        'title' => ['ar' => 'توصيل سريع', 'nl' => 'Snelle levering', 'en' => 'Fast delivery'],
        'description' => ['ar' => 'وصف مختصر', 'nl' => 'Korte beschrijving', 'en' => 'Short description'],
        'icon' => 'truck',
        'is_active' => false,
    ]);

    $this->get('/ar')
        ->assertOk()
        ->assertDontSee('خيارات الطلب');
});
