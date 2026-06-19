<?php

declare(strict_types=1);

namespace Inso\Els\Exception;

/**
 * Thrown from {@see \Inso\Els\Options} when the configuration is invalid
 * (missing API key, malformed endpoint, …). This is the only exception a
 * normal application is expected to handle — surfaced at startup, not runtime.
 */
final class ConfigException extends ElsException
{
}
