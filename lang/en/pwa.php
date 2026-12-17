<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/en/pwa.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    Strings for the PWA install banner shown to visitors when installable.
 *
 * 🧩 يعتمد على:
 *    - resources/views/components/layouts/partials/pwa-install.blade.php
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [
    'title' => 'Install the Yemeni Kitchen app',
    'subtitle' => 'Faster access and notifications, straight from your home screen.',
    'install' => 'Install app',
    'dismiss' => 'Later',

    'ios' => [
        'title' => 'Add the app to your home screen',
        'step_share' => 'Tap the Share button in Safari.',
        'step_add' => 'Choose “Add to Home Screen”.',
    ],
];
