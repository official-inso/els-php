<?php

declare(strict_types=1);

/** Уровни-шорткаты: debug / info / warning / error / critical. */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$els->debug('промах кэша', ['meta' => ['key' => 'user:42']]);
$els->info('пользователь вошёл', ['meta' => ['userId' => 42]]);
$els->warning('медленный запрос', ['durationMs' => 1850, 'meta' => ['query' => 'orders.list']]);
$els->error('не удалось отправить письмо', ['meta' => ['to' => 'a@b.co']]);
$els->critical('база данных недоступна');

$els->flush();
