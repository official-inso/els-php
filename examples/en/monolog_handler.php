<?php

declare(strict_types=1);

/**
 * Ship existing Monolog logs to ELS. Existing `$log->error(...)` calls flow to
 * ELS unchanged; a `context['exception']` Throwable is captured with its stack.
 *
 * Requires monolog/monolog ^3.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Integration\MonologHandler;
use Monolog\Level;
use Monolog\Logger;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$log = new Logger('app');
$log->pushHandler(new MonologHandler($els, Level::Warning));

$log->warning('cache rebuild took too long', ['durationMs' => 4200]);

try {
    throw new RuntimeException('checkout failed');
} catch (Throwable $e) {
    $log->error('unhandled in checkout', ['exception' => $e, 'orderId' => 'ORD-7']);
}

$els->flush();
