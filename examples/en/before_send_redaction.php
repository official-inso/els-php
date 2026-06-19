<?php

declare(strict_types=1);

/** Scrub PII / drop noise with a beforeSend hook (return null to drop). */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\ErrorEntry;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'my-app',
    'beforeSend' => function (ErrorEntry $entry): ?ErrorEntry {
        // Drop health-check noise entirely.
        if ($entry->url !== null && str_starts_with($entry->url, '/healthz')) {
            return null;
        }
        // Redact emails from the message.
        $entry->message = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/', '<email>', $entry->message) ?? $entry->message;
        // Redact a sensitive meta key.
        if (isset($entry->meta['authorization'])) {
            $entry->meta['authorization'] = '<redacted>';
        }
        return $entry;
    },
]);

$els->error('login failed for ann@example.com', ['meta' => ['authorization' => 'Bearer secret']]);
$els->flush();
