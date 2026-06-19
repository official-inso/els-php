# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.5.2] - 2026-06-19

### Added
- Initial release of the PHP client for the Error Logs Service (ELS).
- Non-blocking capture API: `captureException()`, `captureMessage()`, `capture()`,
  and level shortcuts (`debug`/`info`/`warning`/`error`/`critical`).
- Guaranteed delivery via `sendSync()`; `isHealthy()` health check.
- In-process batching with shutdown flush (and optional `fastcgi_finish_request()`),
  exponential-backoff retries that honour `Retry-After`, and a disk spool that
  replays events after transient outages.
- Process-wide scope (`setUser`/`setTag`/`setExtra`) and `child()` loggers for
  per-request context.
- Sampling, minimum-level filtering and a `beforeSend` hook for PII scrubbing.
- Integrations: Monolog handler, PSR-3 logger, PSR-15 middleware, Laravel service
  provider, Symfony exception listener.
- Automatic capture of uncaught exceptions, escalated errors and fatals.
