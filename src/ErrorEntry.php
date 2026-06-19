<?php

declare(strict_types=1);

namespace Inso\Els;

use Throwable;

/**
 * A single error/log entry sent to ELS.
 *
 * Only {@see ErrorEntry::$message} is required; the client fills sensible
 * defaults (timestamp, sessionId, identity fields) before sending. Public
 * properties are intentionally mutable so a `beforeSend` hook can scrub them.
 */
final class ErrorEntry
{
    // Field length limits enforced by the ELS ingest API (we truncate to stay
    // well clear of 400 VALIDATION_ERROR responses).
    private const MAX_MESSAGE = 10_000;
    private const MAX_URL = 2_000;
    private const MAX_STACK = 50_000;
    private const MAX_USER_AGENT = 1_000;
    private const MAX_TINY = 20;       // language, screenSize, viewportSize
    private const MAX_REFERRER = 2_000;
    private const MAX_SERVICE = 100;
    private const MAX_ENV = 50;
    private const MAX_APP_SLUG = 50;
    private const MAX_SESSION = 100;
    private const MAX_APP_VERSION = 128;

    /** @var array<string,mixed>|null */
    public ?array $meta;

    /**
     * @param array<string,mixed>|null $meta
     */
    public function __construct(
        public string $message,
        public ?Level $level = null,
        public ?Source $source = null,
        public ?string $url = null,
        public ?string $timestamp = null,
        public ?string $stack = null,
        public ?string $componentStack = null,
        public ?string $userAgent = null,
        public ?string $language = null,
        public ?string $screenSize = null,
        public ?string $viewportSize = null,
        public ?string $referrer = null,
        public ?string $browser = null,
        public ?string $errorCategory = null,
        public ?string $appSlug = null,
        public ?string $serviceName = null,
        public ?string $deploymentEnv = null,
        public ?string $appVersion = null,
        public ?string $fingerprint = null,
        public ?string $sessionId = null,
        public ?string $traceId = null,
        public ?int $httpStatus = null,
        public ?int $durationMs = null,
        ?array $meta = null,
    ) {
        $this->meta = $meta;
    }

    /**
     * Build an entry from a {@see Throwable}, capturing the full stack trace.
     *
     * @param array<string,mixed> $extra additional ErrorEntry fields (level, url, meta, …)
     */
    public static function fromThrowable(Throwable $e, array $extra = []): self
    {
        $message = $e->getMessage();
        if ($message === '') {
            $message = (new \ReflectionClass($e))->getShortName();
        }
        $entry = new self(message: $message);
        $entry->stack = StackTrace::fromThrowable($e);
        $entry->errorCategory = (new \ReflectionClass($e))->getShortName();
        // error chain (previous exceptions) → meta for grouping/debugging
        $causes = [];
        for ($prev = $e->getPrevious(); $prev !== null; $prev = $prev->getPrevious()) {
            $causes[] = $prev->getMessage() !== '' ? $prev->getMessage() : $prev::class;
        }
        if ($causes !== []) {
            $entry->meta = ['error.causes' => $causes];
        }
        $entry->applyArray($extra);
        return $entry;
    }

    /**
     * Apply a loose map of fields (used by capture* convenience methods).
     *
     * @param array<string,mixed> $fields
     */
    public function applyArray(array $fields): void
    {
        foreach ($fields as $key => $value) {
            if ($value === null) {
                continue;
            }
            match ($key) {
                'level' => $this->level = $value instanceof Level ? $value : Level::tryFromName((string) $value),
                'source' => $this->source = $value instanceof Source ? $value : Source::tryFrom((string) $value),
                'message' => $this->message = (string) $value,
                'url' => $this->url = (string) $value,
                'timestamp' => $this->timestamp = (string) $value,
                'stack' => $this->stack = (string) $value,
                'componentStack' => $this->componentStack = (string) $value,
                'userAgent' => $this->userAgent = (string) $value,
                'language' => $this->language = (string) $value,
                'screenSize' => $this->screenSize = (string) $value,
                'viewportSize' => $this->viewportSize = (string) $value,
                'referrer' => $this->referrer = (string) $value,
                'browser' => $this->browser = (string) $value,
                'errorCategory' => $this->errorCategory = (string) $value,
                'appSlug' => $this->appSlug = (string) $value,
                'serviceName' => $this->serviceName = (string) $value,
                'deploymentEnv' => $this->deploymentEnv = (string) $value,
                'appVersion' => $this->appVersion = (string) $value,
                'fingerprint' => $this->fingerprint = (string) $value,
                'sessionId' => $this->sessionId = (string) $value,
                'traceId' => $this->traceId = (string) $value,
                'httpStatus' => $this->httpStatus = (int) $value,
                'durationMs' => $this->durationMs = (int) $value,
                'meta' => $this->meta = is_array($value) ? array_merge($this->meta ?? [], $value) : $this->meta,
                default => $this->meta = array_merge($this->meta ?? [], [$key => $value]),
            };
        }
    }

    /**
     * Serialize to the ELS wire format: camelCase keys, nulls omitted, strings
     * truncated to the API limits.
     *
     * @return array<string,mixed>
     */
    public function toPayload(): array
    {
        $out = ['message' => self::trunc($this->message, self::MAX_MESSAGE)];

        $put = static function (array &$o, string $k, ?string $v, int $max): void {
            if ($v !== null && $v !== '') {
                $o[$k] = self::trunc($v, $max);
            }
        };

        if ($this->level !== null) {
            $out['level'] = $this->level->value;
        }
        if ($this->source !== null) {
            $out['source'] = $this->source->value;
        }
        $put($out, 'url', $this->url, self::MAX_URL);
        if ($this->timestamp !== null) {
            $out['timestamp'] = $this->timestamp;
        }
        $put($out, 'stack', $this->stack, self::MAX_STACK);
        $put($out, 'componentStack', $this->componentStack, self::MAX_STACK);
        $put($out, 'userAgent', $this->userAgent, self::MAX_USER_AGENT);
        $put($out, 'language', $this->language, self::MAX_TINY);
        $put($out, 'screenSize', $this->screenSize, self::MAX_TINY);
        $put($out, 'viewportSize', $this->viewportSize, self::MAX_TINY);
        $put($out, 'referrer', $this->referrer, self::MAX_REFERRER);
        $put($out, 'browser', $this->browser, self::MAX_TINY * 5);
        $put($out, 'errorCategory', $this->errorCategory, self::MAX_SERVICE);
        $put($out, 'appSlug', $this->appSlug, self::MAX_APP_SLUG);
        $put($out, 'serviceName', $this->serviceName, self::MAX_SERVICE);
        $put($out, 'deploymentEnv', $this->deploymentEnv, self::MAX_ENV);
        $put($out, 'appVersion', $this->appVersion, self::MAX_APP_VERSION);
        $put($out, 'fingerprint', $this->fingerprint, self::MAX_SESSION);
        $put($out, 'sessionId', $this->sessionId, self::MAX_SESSION);
        $put($out, 'traceId', $this->traceId, self::MAX_SESSION);
        if ($this->httpStatus !== null) {
            $out['httpStatus'] = max(0, min(599, $this->httpStatus));
        }
        if ($this->durationMs !== null) {
            $out['durationMs'] = max(0, min(86_400_000, $this->durationMs));
        }
        if ($this->meta !== null && $this->meta !== []) {
            $out['meta'] = $this->meta;
        }

        return $out;
    }

    /**
     * Rebuild an entry from a wire payload (used when replaying the disk spool).
     *
     * @param array<string,mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        $message = isset($payload['message']) ? (string) $payload['message'] : '';
        $entry = new self(message: $message);
        unset($payload['message'], $payload['traceId']); // server issues its own traceId
        $entry->applyArray($payload);
        return $entry;
    }

    private static function trunc(string $value, int $max): string
    {
        if (mb_strlen($value, 'UTF-8') <= $max) {
            return $value;
        }
        return mb_substr($value, 0, $max, 'UTF-8');
    }
}
