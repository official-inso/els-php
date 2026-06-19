<?php

declare(strict_types=1);

/**
 * Контроль объёма: minLevel отсекает всё ниже порога; sampleRate оставляет долю
 * событий (critical никогда не отбрасывается сэмплингом).
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Level;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'my-app',
    'minLevel' => Level::Warning, // debug/info отбрасываются
    'sampleRate' => 0.25,         // ~25% warning/error; все critical
]);

$els->info('отброшено — ниже minLevel');
$els->warning('сохраняется примерно в 25% случаев');
$els->critical('сохраняется всегда');

echo json_encode($els->getStats()->toArray()), "\n";
$els->flush();
