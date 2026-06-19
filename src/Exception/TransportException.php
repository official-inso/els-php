<?php

declare(strict_types=1);

namespace Inso\Els\Exception;

/**
 * Raised internally when an HTTP request ultimately fails. Caught inside the
 * client (events are then spooled to disk) — it never escapes to user code.
 */
final class TransportException extends ElsException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly bool $retryable = true,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
