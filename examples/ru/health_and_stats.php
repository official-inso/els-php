<?php

declare(strict_types=1);

/** Операционные помощники: проверка доступности и счётчики времени выполнения. */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

echo 'сервер доступен: ', ($els->isHealthy() ? 'да' : 'нет'), "\n";

$els->info('событие один');
$els->error('событие два');
$els->flush();

// enqueued / dropped / sent / failed / sampled
echo json_encode($els->getStats()->toArray(), JSON_PRETTY_PRINT), "\n";
