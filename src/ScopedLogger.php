<?php

declare(strict_types=1);

namespace Inso\Els;

use Throwable;

/**
 * A logger bound to a forked {@see Scope} (request/user context). Created via
 * {@see Client::child()}; shares the parent client's buffer, transport and
 * spool, so its entries are flushed together with everything else.
 */
final class ScopedLogger
{
    public function __construct(
        private readonly Client $client,
        private readonly Scope $scope,
    ) {
    }

    /** @param array<string,mixed> $extra */
    public function captureException(Throwable $e, array $extra = []): void
    {
        $entry = ErrorEntry::fromThrowable($e, $extra + ['level' => $this->client->options()->defaultLevel]);
        $this->client->dispatch($entry, $this->scope);
    }

    /** @param array<string,mixed> $fields */
    public function captureMessage(string $message, Level|string|null $level = null, array $fields = []): void
    {
        $entry = new ErrorEntry(message: $message);
        if ($level !== null) {
            $entry->level = $level instanceof Level ? $level : Level::tryFromName($level);
        }
        $entry->applyArray($fields);
        $this->client->dispatch($entry, $this->scope);
    }

    /** @param array<string,mixed> $fields */
    public function debug(string $message, array $fields = []): void
    {
        $this->captureMessage($message, Level::Debug, $fields);
    }

    /** @param array<string,mixed> $fields */
    public function info(string $message, array $fields = []): void
    {
        $this->captureMessage($message, Level::Info, $fields);
    }

    /** @param array<string,mixed> $fields */
    public function warning(string $message, array $fields = []): void
    {
        $this->captureMessage($message, Level::Warning, $fields);
    }

    /** @param array<string,mixed> $fields */
    public function error(string $message, array $fields = []): void
    {
        $this->captureMessage($message, Level::Error, $fields);
    }

    /** @param array<string,mixed> $fields */
    public function critical(string $message, array $fields = []): void
    {
        $this->captureMessage($message, Level::Critical, $fields);
    }

    /**
     * Nest another layer of context onto this logger.
     *
     * @param array<string,mixed> $bindings
     */
    public function child(array $bindings = []): self
    {
        $scope = $this->scope->fork();
        if ($bindings !== []) {
            $scope->mergeMeta($bindings);
        }
        return new self($this->client, $scope);
    }
}
