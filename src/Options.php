<?php

declare(strict_types=1);

namespace Inso\Els;

use Inso\Els\Exception\ConfigException;

/**
 * Immutable client configuration. Build with {@see Options::fromArray()} or pass
 * the same array straight to {@see Client::__construct()}.
 */
final class Options
{
    public const VERSION = '0.5.2';
    public const DEFAULT_ENDPOINT = 'https://api.insoweb.ru/els';

    /**
     * @param 'bearer'|'x-api-key'        $authHeader
     * @param (callable(ErrorEntry):?ErrorEntry)|null $beforeSend
     * @param (callable(\Throwable):void)|null        $onError
     * @param array<string,scalar>        $defaultTags
     * @param array<string,mixed>         $defaultMeta
     */
    private function __construct(
        public readonly string $apiKey,
        public readonly string $appSlug,
        public readonly string $endpoint,
        public readonly string $deploymentEnv,
        public readonly ?string $serviceName,
        public readonly ?string $appVersion,
        public readonly string $authHeader,
        public readonly float $timeout,
        public readonly int $maxRetries,
        public readonly float $retryBaseDelay,
        public readonly int $batchSize,
        public readonly int $queueCapacity,
        public readonly bool $flushOnShutdown,
        public readonly bool $useFastcgiFinish,
        public readonly bool $async,
        public readonly bool $gzip,
        public readonly ?string $spoolDir,
        public readonly int $maxSpoolBytes,
        public readonly float $sampleRate,
        public readonly ?Level $minLevel,
        public readonly Level $defaultLevel,
        public readonly Source $defaultSource,
        public readonly bool $registerHandlers,
        public readonly bool $debug,
        public readonly array $defaultTags,
        public readonly array $defaultMeta,
        public readonly mixed $beforeSend,
        public readonly mixed $onError,
    ) {
    }

    /**
     * @param array<string,mixed> $c
     */
    public static function fromArray(array $c): self
    {
        $apiKey = (string) ($c['apiKey'] ?? '');
        if ($apiKey === '') {
            throw new ConfigException('ELS: "apiKey" is required.');
        }
        $appSlug = (string) ($c['appSlug'] ?? '');
        if ($appSlug === '') {
            throw new ConfigException('ELS: "appSlug" is required.');
        }

        $endpoint = (string) ($c['endpoint'] ?? (getenv('ELS_ENDPOINT') ?: self::DEFAULT_ENDPOINT));
        $endpoint = rtrim($endpoint, '/');
        $scheme = parse_url($endpoint, PHP_URL_SCHEME);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new ConfigException("ELS: invalid endpoint \"{$endpoint}\" (must be http/https).");
        }

        $authHeader = ($c['authHeader'] ?? 'bearer') === 'x-api-key' ? 'x-api-key' : 'bearer';
        // `environment` / `release` are friendly aliases for deploymentEnv / appVersion.
        $deploymentEnv = (string) ($c['deploymentEnv'] ?? $c['environment'] ?? 'DEV');
        $appVersion = isset($c['appVersion']) || isset($c['release'])
            ? (string) ($c['appVersion'] ?? $c['release'])
            : null;

        $minLevel = $c['minLevel'] ?? null;
        if ($minLevel !== null && ! $minLevel instanceof Level) {
            $minLevel = Level::tryFromName((string) $minLevel);
        }
        $defaultLevel = $c['defaultLevel'] ?? Level::Error;
        if (! $defaultLevel instanceof Level) {
            $defaultLevel = Level::tryFromName((string) $defaultLevel) ?? Level::Error;
        }
        $defaultSource = $c['defaultSource'] ?? Source::Server;
        if (! $defaultSource instanceof Source) {
            $defaultSource = Source::tryFrom((string) $defaultSource) ?? Source::Server;
        }

        $sampleRate = (float) ($c['sampleRate'] ?? 1.0);
        if ($sampleRate <= 0.0 || $sampleRate > 1.0) {
            $sampleRate = 1.0;
        }

        return new self(
            apiKey: $apiKey,
            appSlug: $appSlug,
            endpoint: $endpoint,
            deploymentEnv: $deploymentEnv,
            serviceName: isset($c['serviceName']) ? (string) $c['serviceName'] : null,
            appVersion: $appVersion,
            authHeader: $authHeader,
            timeout: (float) ($c['timeout'] ?? 10.0),
            maxRetries: max(0, (int) ($c['maxRetries'] ?? 3)),
            retryBaseDelay: (float) ($c['retryBaseDelay'] ?? 1.0),
            batchSize: max(1, (int) ($c['batchSize'] ?? 50)),
            queueCapacity: max(1, (int) ($c['queueCapacity'] ?? 10_000)),
            flushOnShutdown: (bool) ($c['flushOnShutdown'] ?? true),
            useFastcgiFinish: (bool) ($c['useFastcgiFinish'] ?? false),
            async: (bool) ($c['async'] ?? false),
            gzip: (bool) ($c['gzip'] ?? true),
            spoolDir: isset($c['spoolDir']) ? (string) $c['spoolDir'] : null,
            maxSpoolBytes: max(0, (int) ($c['maxSpoolBytes'] ?? 100 * 1024 * 1024)),
            sampleRate: $sampleRate,
            minLevel: $minLevel,
            defaultLevel: $defaultLevel,
            defaultSource: $defaultSource,
            registerHandlers: (bool) ($c['registerHandlers'] ?? false),
            debug: (bool) ($c['debug'] ?? false),
            defaultTags: (array) ($c['defaultTags'] ?? []),
            defaultMeta: (array) ($c['defaultMeta'] ?? []),
            beforeSend: is_callable($c['beforeSend'] ?? null) ? $c['beforeSend'] : null,
            onError: is_callable($c['onError'] ?? null) ? $c['onError'] : null,
        );
    }
}
