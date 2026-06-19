<?php

declare(strict_types=1);

/**
 * Graceful shutdown. The client flushes automatically at request end; for
 * FastCGI you can return the response first and ship logs afterwards.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;

$els = new Client([
    'apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key',
    'appSlug' => 'web',
    'flushOnShutdown' => true,    // default — flush buffered events at shutdown
    'useFastcgiFinish' => true,   // send the HTTP response, THEN flush to ELS
]);

$els->info('request handled');

// ... your code returns the response ...
// At shutdown: fastcgi_finish_request() (if available) runs, then flush().

// For long-running workers, flush/close explicitly between units of work:
$els->flush();
// $els->close(); // on worker exit
