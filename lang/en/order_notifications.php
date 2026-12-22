<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/en/order_notifications.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    Customer-facing order notification texts, in the language stored on the
 *    order itself (orders.locale) — never the admin panel or server locale.
 *
 * 🧩 يعتمد على:
 *    - app/Services/OrderNotificationService.php
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [

    // ⏱️ Estimated preparation time set/updated — :estimated_time is built below
    'prep_time' => 'Hello! The estimated preparation time for your order is :estimated_time. We will notify you as soon as your order is ready. Thank you for ordering from our restaurant.',

    // ✅ Order marked as ready
    'ready' => 'Hello! Your order is now ready. You can collect it. Thank you for choosing our restaurant.',

    // 🕒 Localized estimated-time representations (minutes and/or clock time)
    'estimated_time' => [
        'minutes_and_clock' => ':minutes minutes (around :time)',
        'minutes' => ':minutes minutes',
        'clock' => 'around :time',
        'unknown' => 'not specified',
    ],

];
