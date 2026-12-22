<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/nl/connection.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    Teksten voor de verbindingsstatus-indicator die op de hele site verschijnt.
 *
 * 🧩 يعتمد على:
 *    - resources/views/components/layouts/partials/connection-status.blade.php
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [
    // Apparaat heeft de netwerkverbinding verloren
    'offline' => 'Geen internetverbinding. Controleer uw verbinding.',
    // Verbinding hersteld na verlies
    'online' => 'De internetverbinding is hersteld.',
    // Server tijdelijk onbereikbaar terwijl het netwerk nog actief is
    'server' => 'De server is tijdelijk niet bereikbaar. We proberen het automatisch opnieuw.',
];
