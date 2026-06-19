<?php

declare(strict_types=1);

/**
 * Минимальный пример: инициализация клиента, захват исключения и сообщения,
 * затем сброс при завершении (происходит автоматически — здесь показан явно).
 *
 *   php examples/ru/quickstart.php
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
    throw new RuntimeException('Платёжный шлюз не ответил вовремя');
} catch (Throwable $e) {
    $els->captureException($e, ['meta' => ['orderId' => 'ORD-1024']]);
}

$els->info('worker запущен', ['meta' => ['pid' => getmypid()]]);

// Необязательно — буфер также сбрасывается автоматически при завершении.
$els->flush();
