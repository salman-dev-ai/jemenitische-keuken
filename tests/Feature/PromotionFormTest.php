<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| اختبارات نموذج العروض (Promotions) في لوحة التحكم
|--------------------------------------------------------------------------
| يتحقق من أن صفحة إنشاء عرض تُرسم دون خطأ نوعي في إعدادات تغيير حجم الصور،
| إذ يفرض Filament توقيع (string|Closure|null) على عرض/ارتفاع التصغير،
| وهذا الملف يفعّل strict_types فيلزم تمرير القيم كنصوص.
*/

beforeEach(function () {
    $this->withoutVite();

    Role::findOrCreate('super_admin');

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin);
});

it('renders the create promotion page without a type error', function () {
    $this->get('/admin/promotions/create')
        ->assertOk()
        ->assertSee('صورة البطاقة');
});
