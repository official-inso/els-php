<?php

declare(strict_types=1);

/**
 * Обогащение событий текущим HTTP-запросом (url, user agent, язык, referrer,
 * http.* в meta). Работает как из обычного $_SERVER, так и из PSR-7 запроса.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Context;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'web']);

$requestFields = Context::fromServer($_SERVER);

try {
    // ... обработка запроса ...
    throw new RuntimeException('контроллер упал');
} catch (Throwable $e) {
    $els->captureException($e, $requestFields);
}

$els->flush();
