<?php

declare(strict_types=1);

/**
 * Отправка существующих логов Monolog в ELS. Текущие вызовы `$log->error(...)`
 * улетают в ELS без изменений; Throwable в `context['exception']` захватывается
 * вместе со стеком.
 *
 * Требуется monolog/monolog ^3.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Integration\MonologHandler;
use Monolog\Level;
use Monolog\Logger;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$log = new Logger('app');
$log->pushHandler(new MonologHandler($els, Level::Warning));

$log->warning('пересборка кэша заняла слишком долго', ['durationMs' => 4200]);

try {
    throw new RuntimeException('оформление заказа упало');
} catch (Throwable $e) {
    $log->error('необработанное при оформлении', ['exception' => $e, 'orderId' => 'ORD-7']);
}

$els->flush();
