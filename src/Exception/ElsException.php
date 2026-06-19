<?php

declare(strict_types=1);

namespace Inso\Els\Exception;

/**
 * Base class for all exceptions thrown by the SDK. Capture calls never throw;
 * only explicit configuration mistakes and {@see TransportException} (internal)
 * use this hierarchy.
 */
class ElsException extends \RuntimeException
{
}
