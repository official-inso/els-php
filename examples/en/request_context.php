<?php

declare(strict_types=1);

/**
 * Enrich events with the current HTTP request (url, user agent, language,
 * referrer, http.* meta). Works from a plain $_SERVER or a PSR-7 request.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Context;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'web']);

$requestFields = Context::fromServer($_SERVER);

try {
    // ... handle the request ...
    throw new RuntimeException('controller blew up');
} catch (Throwable $e) {
    $els->captureException($e, $requestFields);
}

$els->flush();
