<?php

declare(strict_types=1);

/**
 * PSR-15 middleware: per-request child logger, optional request logging and
 * automatic capture of unhandled throwables (re-thrown for your own handler).
 *
 * Add to any PSR-15 stack (Slim, Mezzio, Laminas, …):
 *
 *   $app->add(new Inso\Els\Integration\Psr15Middleware($els, logRequests: true));
 *
 * Requires psr/http-server-middleware.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Integration\Psr15Middleware;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'api']);

$middleware = new Psr15Middleware($els, logRequests: true);

// $app->add($middleware);  // framework-specific registration
unset($middleware);
