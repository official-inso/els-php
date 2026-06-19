<?php

declare(strict_types=1);

/** Severity shortcuts: debug / info / warning / error / critical. */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$els->debug('cache miss', ['meta' => ['key' => 'user:42']]);
$els->info('user signed in', ['meta' => ['userId' => 42]]);
$els->warning('slow query', ['durationMs' => 1850, 'meta' => ['query' => 'orders.list']]);
$els->error('failed to send email', ['meta' => ['to' => 'a@b.co']]);
$els->critical('database unreachable');

$els->flush();
