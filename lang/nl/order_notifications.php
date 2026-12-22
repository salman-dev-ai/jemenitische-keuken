<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/nl/order_notifications.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    Klantgerichte bestelnotificaties in de taal die op de bestelling zelf
 *    is opgeslagen (orders.locale) — nooit de taal van het beheerpaneel.
 *
 * 🧩 يعتمد على:
 *    - app/Services/OrderNotificationService.php
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [

    // ⏱️ Geschatte bereidingstijd ingesteld/aangepast — :estimated_time wordt hieronder opgebouwd
    'prep_time' => 'Hallo! De geschatte bereidingstijd van uw bestelling is :estimated_time. We laten u weten zodra uw bestelling klaar is. Bedankt voor uw bestelling bij ons restaurant.',

    // ✅ Bestelling gereed gemeld
    'ready' => 'Hallo! Uw bestelling is nu klaar. U kunt deze ophalen. Bedankt dat u voor ons restaurant heeft gekozen.',

    // 🕒 Gelokaliseerde weergave van de geschatte tijd (minuten en/of kloktijd)
    'estimated_time' => [
        'minutes_and_clock' => ':minutes minuten (rond :time)',
        'minutes' => ':minutes minuten',
        'clock' => 'rond :time',
        'unknown' => 'niet opgegeven',
    ],

];
