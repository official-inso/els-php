<?php

declare(strict_types=1);

namespace Inso\Els;

use Throwable;

/**
 * Renders a {@see Throwable} (including its chain of previous exceptions) into a
 * compact, human-readable stack-trace string for the ELS `stack` field.
 */
final class StackTrace
{
    public static function fromThrowable(Throwable $e): string
    {
        $parts = [];
        $current = $e;
        $depth = 0;
        while ($current !== null && $depth < 10) {
            $header = sprintf(
                '%s: %s in %s:%d',
                $current::class,
                $current->getMessage(),
                $current->getFile(),
                $current->getLine(),
            );
            $parts[] = $header . "\n" . $current->getTraceAsString();
            $current = $current->getPrevious();
            $depth++;
            if ($current !== null) {
                $parts[] = 'Caused by:';
            }
        }
        return implode("\n", $parts);
    }
}
