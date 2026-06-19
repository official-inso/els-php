<?php

declare(strict_types=1);

/** Operational helpers: reachability check and runtime counters. */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

echo 'server reachable: ', ($els->isHealthy() ? 'yes' : 'no'), "\n";

$els->info('event one');
$els->error('event two');
$els->flush();

// enqueued / dropped / sent / failed / sampled
echo json_encode($els->getStats()->toArray(), JSON_PRETTY_PRINT), "\n";
