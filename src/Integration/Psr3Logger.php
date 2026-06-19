<?php

declare(strict_types=1);

namespace Inso\Els\Integration;

use Inso\Els\Client;
use Inso\Els\ErrorEntry;
use Inso\Els\Level;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Stringable;
use Throwable;

/**
 * A PSR-3 {@see \Psr\Log\LoggerInterface} backed by ELS. Pass it anywhere a
 * PSR-3 logger is expected; `{placeholder}` interpolation is supported and a
 * `context['exception']` Throwable is captured with its stack trace.
 */
final class Psr3Logger extends AbstractLogger
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @param mixed                $level
     * @param string|Stringable    $message
     * @param array<string,mixed>  $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $elsLevel = self::mapLevel(is_string($level) ? $level : LogLevel::ERROR);
        $text = self::interpolate((string) $message, $context);

        $meta = [];
        foreach ($context as $k => $v) {
            if ($k === 'exception' && $v instanceof Throwable) {
                continue;
            }
            $meta[$k] = $v;
        }

        $exception = $context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            $this->client->captureException($exception, ['level' => $elsLevel, 'message' => $text, 'meta' => $meta]);
            return;
        }

        $entry = new ErrorEntry(message: $text, level: $elsLevel);
        if ($meta !== []) {
            $entry->meta = $meta;
        }
        $this->client->capture($entry);
    }

    private static function mapLevel(string $level): Level
    {
        return match ($level) {
            LogLevel::DEBUG => Level::Debug,
            LogLevel::INFO, LogLevel::NOTICE => Level::Info,
            LogLevel::WARNING => Level::Warning,
            LogLevel::ERROR => Level::Error,
            LogLevel::CRITICAL, LogLevel::ALERT, LogLevel::EMERGENCY => Level::Critical,
            default => Level::Error,
        };
    }

    /** @param array<string,mixed> $context */
    private static function interpolate(string $message, array $context): string
    {
        if (! str_contains($message, '{')) {
            return $message;
        }
        $replacements = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value instanceof Stringable) {
                $replacements['{' . $key . '}'] = (string) $value;
            }
        }
        return strtr($message, $replacements);
    }
}
