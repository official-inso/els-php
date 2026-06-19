<?php

declare(strict_types=1);

/**
 * PSR-15 middleware: дочерний логгер с контекстом запроса, опциональное
 * логирование запросов и автозахват непойманных исключений (с пробросом
 * дальше для вашего собственного обработчика).
 *
 * Добавьте в любой PSR-15 стек (Slim, Mezzio, Laminas, …):
 *
 *   $app->add(new Inso\Els\Integration\Psr15Middleware($els, logRequests: true));
 *
 * Требуется psr/http-server-middleware.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Integration\Psr15Middleware;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'api']);

$middleware = new Psr15Middleware($els, logRequests: true);

// $app->add($middleware);  // регистрация зависит от фреймворка
unset($middleware);
