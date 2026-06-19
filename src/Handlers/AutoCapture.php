<?php

declare(strict_types=1);

namespace Inso\Els\Handlers;

use ErrorException;
use Inso\Els\Client;
use Inso\Els\Level;
use Throwable;

/**
 * Wires PHP's global error/exception/shutdown hooks to a {@see Client} so
 * uncaught throwables, escalated errors and fatals are captured automatically.
 * Previous handlers are chained, not replaced.
 */
final class AutoCapture
{
    private static bool $registered = false;

    public static function register(Client $client): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        $previousException = set_exception_handler(static function (Throwable $e) use ($client, &$previousException): void {
            $client->captureException($e, ['level' => Level::Critical]);
            $client->flush();
            if (is_callable($previousException)) {
                $previousException($e);
            }
        });

        $previousError = set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline) use ($client, &$previousError): bool {
            if ((error_reporting() & $errno) === 0) {
                return false; // suppressed (@) or below error_reporting threshold
            }
            $client->captureException(
                new ErrorException($errstr, 0, $errno, $errfile, $errline),
                ['level' => self::levelForErrno($errno)],
            );
            return is_callable($previousError) ? (bool) $previousError($errno, $errstr, $errfile, $errline) : false;
        });

        register_shutdown_function(static function () use ($client): void {
            $error = error_get_last();
            if ($error !== null && ($error['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR)) !== 0) {
                $client->captureException(
                    new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']),
                    ['level' => Level::Critical],
                );
            }
            $client->flush();
        });
    }

    private static function levelForErrno(int $errno): Level
    {
        return match (true) {
            ($errno & (E_WARNING | E_USER_WARNING | E_CORE_WARNING | E_COMPILE_WARNING)) !== 0 => Level::Warning,
            ($errno & (E_NOTICE | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED)) !== 0 => Level::Info,
            default => Level::Error,
        };
    }
}
