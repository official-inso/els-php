<?php

declare(strict_types=1);

/**
 * Корректное завершение. Клиент сбрасывает буфер автоматически в конце запроса;
 * для FastCGI можно сначала отдать ответ клиенту, а логи отправить после.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'web',
    'flushOnShutdown' => true,    // по умолчанию — сброс буфера при завершении
    'useFastcgiFinish' => true,   // сначала отдать HTTP-ответ, ПОТОМ отправить в ELS
]);

$els->info('запрос обработан');

// ... ваш код возвращает ответ ...
// При завершении: сработает fastcgi_finish_request() (если доступна), затем flush().

// Для долгоживущих воркеров — flush/close явно между единицами работы:
$els->flush();
// $els->close(); // при выходе из воркера
