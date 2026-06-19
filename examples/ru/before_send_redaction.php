<?php

declare(strict_types=1);

/** Очистка PII / отсев шума через хук beforeSend (вернуть null — отбросить событие). */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\ErrorEntry;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'my-app',
    'beforeSend' => function (ErrorEntry $entry): ?ErrorEntry {
        // Полностью отбрасываем шум от health-check.
        if ($entry->url !== null && str_starts_with($entry->url, '/healthz')) {
            return null;
        }
        // Маскируем email в сообщении.
        $entry->message = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/', '<email>', $entry->message) ?? $entry->message;
        // Маскируем чувствительный ключ в meta.
        if (isset($entry->meta['authorization'])) {
            $entry->meta['authorization'] = '<redacted>';
        }
        return $entry;
    },
]);

$els->error('вход не выполнен для ann@example.com', ['meta' => ['authorization' => 'Bearer secret']]);
$els->flush();
