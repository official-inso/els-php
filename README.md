# ELS PHP SDK

[![GitHub](https://img.shields.io/badge/github-official--inso%2Fels--php-blue)](https://github.com/official-inso/els-php)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.1-777bb4)](composer.json)

Zero-dependency PHP SDK for the **Error Logs Service (ELS)** — a managed SaaS for centralised event logging (debug → critical) with AI-assisted error triage. Non-blocking capture, in-process batching, retry with backoff, disk spooling, and first-class Monolog / PSR-3 / PSR-15 / Laravel / Symfony integrations. ext-curl only.

## What you get

ELS ships with a built-in admin dashboard. Every event captured by this SDK lands there with full-text search, faceted filtering, AI-assisted diagnosis, and version-aware regression detection.

| | |
|---|---|
| ![Logs list](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/01-error-logs-list.png) | ![Event detail](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/02-event-detail-info.png) |
| Virtual table with facet sidebar (app, env, **version**, source, level, browser, IP, category). Live mode auto-refreshes every 5s. | Full event metadata: timestamps, geo, env, **app version**, fingerprint, session, repetition cards, in-session correlation. |
| ![AI diagnosis](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/03-error-detail-ai.png) | ![Analytics](https://raw.githubusercontent.com/official-inso/els-go/main/docs/screenshots/04-analytics-dashboard.png) |
| Parsed stack trace + AI-assisted diagnosis: what broke, where, how to fix. | Timeline, donuts, top URLs/IPs, hourly heatmap, **version-regression widget**. |

Don't have an API key yet? **[Sign up at lk.insoweb.ru](https://lk.insoweb.ru)** — takes under a minute.

> 🇷🇺 [Документация на русском](README_RU.md)

## Install

Distributed via GitHub for now (not yet on Packagist) — register it as a Composer VCS repository:

```bash
composer config repositories.els vcs https://github.com/official-inso/els-php
composer require inso/els:^0.5
```

No runtime dependencies beyond `ext-curl`, `ext-json` and the `psr/log` interface. PHP 8.1+.

## Quick Start

```php
use Inso\Els\Client;

$els = new Client([
    'apiKey'        => getenv('ELS_API_KEY'),
    'appSlug'       => 'my-service',
    'deploymentEnv' => 'PRODUCTION',
    'appVersion'    => getenv('BUILD_VERSION') ?: null, // see "Versioning"
]);

try {
    riskyOperation();
} catch (\Throwable $e) {
    $els->captureException($e, ['meta' => ['orderId' => 'ORD-1024']]);
}

$els->info('worker started', ['meta' => ['pid' => getmypid()]]);
// Buffered events flush automatically at shutdown; call $els->flush() to force it.
```

## Core Concepts

- **Non-blocking by default.** `captureException()`, `captureMessage()` and the level
  shortcuts enrich an entry, buffer it and return. They never block and never throw.
- **Batching & flush.** Entries are sent in batches when the buffer fills, on an explicit
  `flush()`/`close()`, or automatically at request shutdown. With `useFastcgiFinish` the
  HTTP response is returned to the client first, then logs are shipped.
- **Guaranteed delivery.** `sendSync()` blocks until the server confirms — for the rare
  event you cannot afford to lose.
- **Disk spool.** If the server is unreachable, the batch is written to a JSONL spool and
  replayed on the next flush, surviving restarts and transient outages.
- **Retry & rate limits.** Failed requests retry with exponential backoff and honour the
  `Retry-After` header on HTTP 429.
- **Enrichment.** Timestamp, level, source, app slug, service name, deployment env, app
  version and a per-process session id are filled in automatically.
- **Scope & child loggers.** `setUser()`, `setTag()`, `setExtra()` apply to every event;
  `child(['requestId' => $id])` returns a logger with inherited, per-request context.
- **Sampling & filtering.** `sampleRate` keeps a fraction of events (critical is never
  sampled out); `minLevel` drops anything below a threshold.
- **Automatic capture.** Set `registerHandlers: true` to capture uncaught exceptions,
  escalated errors and fatals.

## Configuration

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `apiKey` | string | — | **Required.** Project API key (`els_…`). |
| `appSlug` | string | — | **Required.** Application identifier. |
| `endpoint` | string | `https://api.insoweb.ru/els` | ELS base URL. |
| `deploymentEnv` | string | `DEV` | `DEV` / `STAGING` / `PRODUCTION` (alias: `environment`). |
| `serviceName` | string | — | Microservice name. |
| `appVersion` | string | — | Any format: semver / CalVer / git SHA (alias: `release`). |
| `authHeader` | `bearer`\|`x-api-key` | `bearer` | Authentication header style. |
| `timeout` | float | `10.0` | HTTP timeout, seconds. |
| `maxRetries` | int | `3` | Retry attempts on 429 / 5xx / network errors. |
| `retryBaseDelay` | float | `1.0` | Exponential backoff base, seconds. |
| `batchSize` | int | `50` | Flush when the buffer reaches this many entries. |
| `queueCapacity` | int | `10000` | Max buffered entries (oldest dropped past this). |
| `flushOnShutdown` | bool | `true` | Flush remaining events at request shutdown. |
| `useFastcgiFinish` | bool | `false` | Send the HTTP response before flushing (FastCGI). |
| `gzip` | bool | `true` | Accept gzip/deflate responses. |
| `spoolDir` | string | system temp | Directory for the disk spool. |
| `maxSpoolBytes` | int | `104857600` | Spool size cap (100 MB); `0` disables spooling. |
| `sampleRate` | float | `1.0` | Keep this fraction of events (critical always kept). |
| `minLevel` | `Level`\|string | — | Drop events below this severity. |
| `defaultLevel` | `Level`\|string | `error` | Level used when none is given. |
| `defaultSource` | `Source`\|string | `server` | Source used when none is given. |
| `registerHandlers` | bool | `false` | Capture uncaught exceptions / errors / fatals. |
| `debug` | bool | `false` | Write SDK diagnostics to STDERR. |
| `defaultTags` | array | `[]` | Tags added to every event. |
| `defaultMeta` | array | `[]` | Meta added to every event. |
| `beforeSend` | callable | — | `fn(ErrorEntry): ?ErrorEntry` — mutate or drop (return null). |
| `onError` | callable | — | `fn(Throwable): void` — SDK-internal error callback. |

## Framework integration

**Monolog** (v3) — ship existing logs:

```php
use Inso\Els\Integration\MonologHandler;
use Monolog\Level;

$log->pushHandler(new MonologHandler($els, Level::Warning));
$log->error('checkout failed', ['exception' => $e]); // captured with stack trace
```

**PSR-3** — drop-in logger:

```php
$logger = new Inso\Els\Integration\Psr3Logger($els);
$logger->warning('user {id} blocked', ['id' => 42]); // interpolated
```

**PSR-15** — request middleware (Slim, Mezzio, Laminas, …):

```php
$app->add(new Inso\Els\Integration\Psr15Middleware($els, logRequests: true));
```

**Laravel** — register `Inso\Els\Integration\LaravelServiceProvider` and forward exceptions
from your handler (`app('els')->captureException($e)`). See [`examples/laravel.php`](examples/en/laravel.php).

**Symfony** — tag `Inso\Els\Integration\SymfonyExceptionListener` as a `kernel.event_subscriber`.
See [`examples/symfony.php`](examples/en/symfony.php).

## Migration

Already using Monolog or Sentry? Keep your logging calls and add ELS as another sink:

- **From Monolog**: push `MonologHandler` onto your existing stack — no call-site changes.
- **From Sentry**: replace `\Sentry\captureException($e)` with `$els->captureException($e)`;
  scope (`setUser`/`setTag`) and a `beforeSend` hook map across directly.

## Versioning

`appVersion` accepts any string — semantic versions (`1.4.2`), CalVer (`2026.06.0`), git
SHAs (`a1b2c3d`) or build dates. ELS detects the format and powers the version-regression
widget; just feed it your build identifier.

## Examples

Runnable scripts in [`examples/`](examples):

- [`quickstart.php`](examples/en/quickstart.php) — init, capture, flush
- [`levels.php`](examples/en/levels.php) — severity shortcuts
- [`send_sync.php`](examples/en/send_sync.php) — guaranteed delivery
- [`user_context.php`](examples/en/user_context.php) — `setUser` / tags
- [`request_context.php`](examples/en/request_context.php) — HTTP request enrichment
- [`monolog_handler.php`](examples/en/monolog_handler.php) — Monolog integration
- [`psr15_middleware.php`](examples/en/psr15_middleware.php) — PSR-15 middleware
- [`laravel.php`](examples/en/laravel.php) / [`symfony.php`](examples/en/symfony.php) — framework wiring
- [`filtering_sampling.php`](examples/en/filtering_sampling.php) — `minLevel` / `sampleRate`
- [`before_send_redaction.php`](examples/en/before_send_redaction.php) — PII scrubbing
- [`graceful_shutdown.php`](examples/en/graceful_shutdown.php) — flush / FastCGI
- [`health_and_stats.php`](examples/en/health_and_stats.php) — health check & counters

## Why ELS

ELS is a focused logging SaaS, not a full observability suite. It optimises for capture
speed, AI-driven triage, and a low integration cost.

- **Zero runtime dependencies.** ext-curl only — no Guzzle, no HTTP stack to pull in.
- **Non-blocking.** Capture calls buffer and return immediately and never throw.
- **AI-assisted diagnosis** on every stack trace, out of the box.
- **5-minute integration.** `composer require` + one constructor.

## Other ELS SDKs

Same wire format, same dashboard — pick by stack.

**PHP** (this repo)
- [`inso/els`](https://github.com/official-inso/els-php) — this SDK

**Node.js family**
- [`@inso_web/els-client`](https://github.com/official-inso/els-client) — base TS / Node / browser client
- [`@inso_web/els-express`](https://github.com/official-inso/els-express) — Express middleware
- [`@inso_web/els-next`](https://github.com/official-inso/els-next) — Next.js helpers
- [`@inso_web/els-nest`](https://github.com/official-inso/els-nest) — NestJS module
- [`@inso_web/els-react`](https://github.com/official-inso/els-react) — React Provider, hooks, ErrorBoundary
- [`@inso_web/els-vue`](https://github.com/official-inso/els-vue) — Vue 3 plugin

**Other stacks**
- [`inso-els`](https://github.com/official-inso/els-python) — Python SDK with `logging` handler
- [`els-go`](https://github.com/official-inso/els-go) — Go SDK with `slog` handler + HTTP middleware
- [`els-c`](https://github.com/official-inso/els-c) — C SDK (libcurl), for high-throughput / embedded
- [`Inso.Els`](https://github.com/official-inso/els-csharp) — .NET (Core + ASP.NET Core + ILogger)
- [`io.github.official-inso:els-core`](https://github.com/official-inso/els-java) — Java + Spring Boot starter + SLF4J

## Pricing

Free tier — **24-hour log retention**. See **[lk.insoweb.ru](https://lk.insoweb.ru)** for the full tariff matrix.

## License

MIT © Inso Systems
