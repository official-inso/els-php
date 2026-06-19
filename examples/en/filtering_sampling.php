<?php

declare(strict_types=1);

/**
 * Volume control: minLevel drops anything below the threshold; sampleRate keeps
 * a fraction of events (critical events are never sampled out).
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Level;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'my-app',
    'minLevel' => Level::Warning, // debug/info are discarded
    'sampleRate' => 0.25,         // keep ~25% of warning/error; all critical
]);

$els->info('discarded — below minLevel');
$els->warning('kept ~25% of the time');
$els->critical('always kept');

echo json_encode($els->getStats()->toArray()), "\n";
$els->flush();
