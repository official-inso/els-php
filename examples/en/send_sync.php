<?php

declare(strict_types=1);

/**
 * Guaranteed delivery: sendSync() blocks until the server confirms. Use for the
 * rare critical event you cannot afford to lose to a crash before the flush.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Level;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$ok = $els->sendSync('billing reconciliation mismatch', Level::Critical, [
    'meta' => ['expected' => 1000, 'actual' => 980],
]);

echo $ok ? "delivered\n" : "delivery failed (spooled for retry)\n";
