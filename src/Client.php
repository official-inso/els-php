<?php

declare(strict_types=1);

namespace Inso\Els;

use Throwable;

/**
 * The ELS client: a non-blocking, zero-dependency error/log shipper.
 *
 * Capture calls ({@see captureException()}, {@see captureMessage()}, the level
 * shortcuts) never block and never throw — they enrich an entry, buffer it, and
 * return. Buffered entries are flushed in batches when the buffer fills, on an
 * explicit {@see flush()}/{@see close()}, or automatically at request shutdown.
 * If the server is unreachable the batch is spooled to disk and replayed later.
 */
final class Client
{
    private readonly Transport $transport;
    private readonly Spool $spool;
    private readonly Stats $stats;
    private readonly string $sessionId;
    private Scope $scope;

    /** @var list<ErrorEntry> */
    private array $buffer = [];

    private bool $closed = false;
    private bool $spoolReplayed = false;

    /**
     * @param array<string,mixed>|Options $config
     */
    public function __construct(array|Options $config)
    {
        $this->options = $config instanceof Options ? $config : Options::fromArray($config);
        $this->transport = new Transport($this->options);
        $this->spool = new Spool($this->options);
        $this->stats = new Stats();
        $this->sessionId = 'els-' . bin2hex(random_bytes(16));
        $this->scope = new Scope($this->options->defaultTags, $this->options->defaultMeta);

        if ($this->options->registerHandlers) {
            Handlers\AutoCapture::register($this);
        }
        if ($this->options->flushOnShutdown) {
            register_shutdown_function(function (): void {
                if ($this->options->useFastcgiFinish && function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                $this->close();
            });
        }
    }

    private readonly Options $options;

    public function options(): Options
    {
        return $this->options;
    }

    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    public function getStats(): Stats
    {
        return new Stats(
            $this->stats->enqueued,
            $this->stats->dropped,
            $this->stats->sent,
            $this->stats->failed,
            $this->stats->sampled,
        );
    }

    // ── capture API (never blocks, never throws) ─────────────────────────────

    /** @param array<string,mixed> $extra */
    public function captureException(Throwable $e, array $extra = []): void
    {
        $entry = ErrorEntry::fromThrowable($e, $extra + ['level' => $this->options->defaultLevel]);
        $this->dispatch($entry, $this->scope);
    }

    /** @param array<string,mixed> $fields */
    public function captureMessage(string $message, Level|string|null $level = null, array $fields = []): void
    {
        $entry = new ErrorEntry(message: $message);
        if ($level !== null) {
            $entry->level = $level instanceof Level ? $level : Level::tryFromName($level);
        }
        $entry->applyArray($fields);
        $this->dispatch($entry, $this->scope);
    }

    public function capture(ErrorEntry $entry): void
    {
        $this->dispatch($entry, $this->scope);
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
     * Send a single entry synchronously, waiting for server confirmation. Use
     * for critical events where delivery must be guaranteed. Returns true on
     * success, false on failure — never throws.
     *
     * @param array<string,mixed> $fields
     */
    public function sendSync(ErrorEntry|string $entryOrMessage, Level|string|null $level = null, array $fields = []): bool
    {
        $entry = $entryOrMessage instanceof ErrorEntry ? $entryOrMessage : new ErrorEntry(message: $entryOrMessage);
        if (! $entryOrMessage instanceof ErrorEntry) {
            if ($level !== null) {
                $entry->level = $level instanceof Level ? $level : Level::tryFromName($level);
            }
            $entry->applyArray($fields);
        }
        $this->enrich($entry);
        $this->scope->applyTo($entry);
        $entry = $this->applyBeforeSend($entry);
        if ($entry === null || ! $this->passesMinLevel($entry)) {
            return false;
        }
        try {
            $this->transport->sendSingle($entry);
            $this->stats->sent++;
            return true;
        } catch (Throwable $e) {
            $this->stats->failed++;
            $this->notify($e);
            return false;
        }
    }

    /** @return bool true if the ELS server is reachable. */
    public function isHealthy(): bool
    {
        try {
            return $this->transport->health();
        } catch (Throwable) {
            return false;
        }
    }

    // ── scope ────────────────────────────────────────────────────────────────

    /** @param array<string,mixed> $extra */
    public function setUser(?string $id, ?string $email = null, ?string $name = null, array $extra = []): void
    {
        $this->scope->setUser($id, $email, $name, $extra);
    }

    public function clearUser(): void
    {
        $this->scope->clearUser();
    }

    public function setTag(string $key, bool|int|float|string $value): void
    {
        $this->scope->setTag($key, $value);
    }

    /** @param array<string,scalar> $tags */
    public function setTags(array $tags): void
    {
        $this->scope->setTags($tags);
    }

    public function setExtra(string $key, mixed $value): void
    {
        $this->scope->setExtra($key, $value);
    }

    /**
     * A child logger that inherits this client's scope plus extra bindings.
     * Useful for per-request context: `$log = $els->child(['requestId' => $id]);`
     *
     * @param array<string,mixed> $bindings merged into meta of every entry
     */
    public function child(array $bindings = []): ScopedLogger
    {
        $scope = $this->scope->fork();
        if ($bindings !== []) {
            $scope->mergeMeta($bindings);
        }
        return new ScopedLogger($this, $scope);
    }

    // ── lifecycle ──────────────────────────────────────────────────────────

    public function flush(): void
    {
        $this->replaySpool();
        if ($this->buffer === []) {
            return;
        }
        $batch = $this->buffer;
        $this->buffer = [];
        $this->send($batch);
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;
        $this->flush();
        $this->transport->close();
    }

    // ── internals (also used by ScopedLogger) ────────────────────────────────

    /** @internal */
    public function dispatch(ErrorEntry $entry, Scope $scope): void
    {
        if ($this->closed) {
            return;
        }
        if (! $this->passesMinLevel($entry)) {
            return;
        }
        // Sampling — critical entries always pass.
        $level = $entry->level ?? $this->options->defaultLevel;
        if ($this->options->sampleRate < 1.0 && $level !== Level::Critical) {
            if (mt_rand() / mt_getrandmax() >= $this->options->sampleRate) {
                $this->stats->sampled++;
                return;
            }
        }

        $this->enrich($entry);
        $scope->applyTo($entry);

        $entry = $this->applyBeforeSend($entry);
        if ($entry === null) {
            return;
        }

        if (count($this->buffer) >= $this->options->queueCapacity) {
            array_shift($this->buffer); // bounded memory: drop oldest
            $this->stats->dropped++;
        }
        $this->buffer[] = $entry;
        $this->stats->enqueued++;

        if (count($this->buffer) >= $this->options->batchSize) {
            $this->flush();
        }
    }

    private function enrich(ErrorEntry $entry): void
    {
        $entry->timestamp ??= (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
        $entry->level ??= $this->options->defaultLevel;
        $entry->source ??= $this->options->defaultSource;
        $entry->appSlug ??= $this->options->appSlug;
        $entry->deploymentEnv ??= $this->options->deploymentEnv;
        $entry->serviceName ??= $this->options->serviceName;
        $entry->appVersion ??= $this->options->appVersion;
        $entry->sessionId ??= $this->sessionId;
    }

    private function applyBeforeSend(ErrorEntry $entry): ?ErrorEntry
    {
        $hook = $this->options->beforeSend;
        if ($hook === null) {
            return $entry;
        }
        try {
            /** @var ErrorEntry|null $result */
            $result = $hook($entry);
            return $result;
        } catch (Throwable $e) {
            $this->notify($e);
            return $entry;
        }
    }

    private function passesMinLevel(ErrorEntry $entry): bool
    {
        $min = $this->options->minLevel;
        if ($min === null) {
            return true;
        }
        $level = $entry->level ?? $this->options->defaultLevel;
        return $level->priority() >= $min->priority();
    }

    /** @param list<ErrorEntry> $batch */
    private function send(array $batch): void
    {
        try {
            $this->transport->sendBatch($batch);
            $this->stats->sent += count($batch);
        } catch (Throwable $e) {
            $this->stats->failed += count($batch);
            $this->notify($e);
            $this->spool->write(array_map(static fn (ErrorEntry $en) => $en->toPayload(), $batch));
        }
    }

    private function replaySpool(): void
    {
        if ($this->spoolReplayed) {
            return;
        }
        $this->spoolReplayed = true;
        $payloads = $this->spool->drain();
        if ($payloads === []) {
            return;
        }
        $entries = array_map(static fn (array $p) => ErrorEntry::fromPayload($p), $payloads);
        foreach (array_chunk($entries, max(1, $this->options->batchSize)) as $chunk) {
            try {
                $this->transport->sendBatch($chunk);
                $this->stats->sent += count($chunk);
            } catch (Throwable $e) {
                $this->notify($e);
                $this->spool->write(array_map(static fn (ErrorEntry $en) => $en->toPayload(), $chunk));
                break; // server still down — keep the rest spooled
            }
        }
    }

    private function notify(Throwable $e): void
    {
        $hook = $this->options->onError;
        if ($hook !== null) {
            try {
                $hook($e);
            } catch (Throwable) {
                // swallow — diagnostics must never break the app
            }
        }
        if ($this->options->debug) {
            fwrite(STDERR, '[els] ' . $e->getMessage() . "\n");
        }
    }
}
