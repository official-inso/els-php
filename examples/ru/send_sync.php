<?php

declare(strict_types=1);

/**
 * Гарантированная доставка: sendSync() блокируется до подтверждения сервера.
 * Используйте для редких критичных событий, потерять которые при падении нельзя.
 */
require __DIR__ . '/../../vendor/autoload.php';

use Inso\Els\Client;
use Inso\Els\Level;

$els = new Client(['apiKey' => getenv('ELS_API_KEY') ?: 'els_your_key', 'appSlug' => 'my-app']);

$ok = $els->sendSync('расхождение при сверке биллинга', Level::Critical, [
    'meta' => ['expected' => 1000, 'actual' => 980],
]);

echo $ok ? "доставлено\n" : "доставка не удалась (отложено в спул)\n";
