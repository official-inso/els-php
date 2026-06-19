<?php

declare(strict_types=1);

/**
 * Minimal usage: initialise the client, capture an exception and a message,
 * then flush on shutdown (automatic — shown explicitly here for clarity).
 *
 *   php examples/quickstart.php
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'my-app',
    'deploymentEnv' => 'PRODUCTION',
    'appVersion' => '1.0.0',
    'serviceName' => 'worker',
]);

try {
    throw new RuntimeException('Payment gateway timed out');
} catch (Throwable $e) {
    $els->captureException($e, ['meta' => ['orderId' => 'ORD-1024']]);
}

$els->info('worker started', ['meta' => ['pid' => getmypid()]]);

// Optional — buffered events are also flushed automatically at shutdown.
$els->flush();
