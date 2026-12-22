<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/en/connection.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    Strings for the connection status indicator shown across the website.
 *
 * 🧩 يعتمد على:
 *    - resources/views/components/layouts/partials/connection-status.blade.php
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [
    // Device lost its network connection
    'offline' => 'No internet connection. Please check your connection.',
    // Connection restored after being lost
    'online' => 'Your internet connection has been restored.',
    // Server temporarily unreachable while the network is still up
    'server' => 'The server is temporarily unreachable. We will retry automatically.',
];
