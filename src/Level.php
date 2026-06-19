<?php

declare(strict_types=1);

namespace Inso\Els;

/**
 * Severity levels accepted by the ELS API, ordered debug < info < warning < error < critical.
 */
enum Level: string
{
    case Debug = 'debug';
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';
    case Critical = 'critical';

    /** Numeric ordering of the level (debug = 0 … critical = 4). */
    public function priority(): int
    {
        return match ($this) {
            self::Debug => 0,
            self::Info => 1,
            self::Warning => 2,
            self::Error => 3,
            self::Critical => 4,
        };
    }

    /** Resolve a level from a string (case-insensitive); null/unknown returns null. */
    public static function tryFromName(?string $name): ?self
    {
        if ($name === null || $name === '') {
            return null;
        }
        return self::tryFrom(strtolower($name));
    }
}
