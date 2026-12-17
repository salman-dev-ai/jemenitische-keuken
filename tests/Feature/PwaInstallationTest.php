<?php

test('the root redirects to the default locale so the app is reachable', function () {
    // الوصول عبر الجذر يعمل بعد إعادة التوجيه إلى اللغة الافتراضية (/nl).
    $this->get('/')->assertRedirect('/nl');
    $this->get('/nl')->assertOk();
});

test('the home page ships the pwa install banner and the early install capture', function () {
    $response = $this->get('/nl');

    $response->assertOk()
        // سكربت الالتقاط المبكر لحدث beforeinstallprompt.
        ->assertSee('beforeinstallprompt', false)
        // بانر التثبيت ومفتاح حفظ الإغلاق في المتصفح.
        ->assertSee('pwa-install-dismissed', false)
        ->assertSee(trans('pwa.install', [], 'nl'));
});
