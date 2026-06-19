<?php

declare(strict_types=1);

/** Attach the current user to every subsequent event (as user.* meta). */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$els->setUser('usr_42', 'ann@example.com', 'Ann Lee', ['plan' => 'pro']);
$els->setTag('region', 'eu-west');

$els->error('subscription renewal failed');

$els->clearUser();
$els->flush();
