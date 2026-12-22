<?php

test('the public layout ships the global connection status indicator once', function () {
    $response = $this->get('/nl');

    $response->assertOk()
        // حاوية Alpine المسؤولة عن الإشعار العائم.
        ->assertSee('x-data="connectionStatus"', false)
        // مستمعا أحداث المتصفح الأصليين.
        ->assertSee("addEventListener('online'", false)
        ->assertSee("addEventListener('offline'", false);
});

test('the connection status strings are defined for every supported locale', function () {
    expect(trans('connection.offline', [], 'ar'))
        ->toBe('لا يوجد اتصال بالإنترنت. يرجى التحقق من اتصالك.')
        ->and(trans('connection.online', [], 'ar'))
        ->toBe('تم استعادة الاتصال بالإنترنت بنجاح.')
        ->and(trans('connection.offline', [], 'en'))
        ->toBe('No internet connection. Please check your connection.')
        ->and(trans('connection.online', [], 'en'))
        ->toBe('Your internet connection has been restored.')
        ->and(trans('connection.offline', [], 'nl'))
        ->toBe('Geen internetverbinding. Controleer uw verbinding.')
        ->and(trans('connection.online', [], 'nl'))
        ->toBe('De internetverbinding is hersteld.');
});

test('the connection status ships the messages of the active locale', function () {
    // كل لغة يجب أن تحمل نصها الخاص في سمات data- لتتبدّل مع تبديل اللغة.
    foreach (['ar', 'en', 'nl'] as $locale) {
        $this->get('/'.$locale)
            ->assertOk()
            ->assertSee('data-offline="'.trans('connection.offline', [], $locale).'"', false)
            ->assertSee('data-online="'.trans('connection.online', [], $locale).'"', false);
    }
});
