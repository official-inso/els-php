<?php

declare(strict_types=1);

/**
 * Symfony integration (reference snippet — not runnable standalone).
 *
 * config/services.yaml:
 *
 *   services:
 *     Inso\Els\Client:
 *       arguments:
 *         - apiKey: '%env(ELS_API_KEY)%'
 *           appSlug: '%env(ELS_APP_SLUG)%'
 *           deploymentEnv: '%kernel.environment%'
 *
 *     Inso\Els\Integration\SymfonyExceptionListener:
 *       arguments: ['@Inso\Els\Client']
 *       tags: ['kernel.event_subscriber']
 *
 * The listener captures every kernel.exception with request context. Inject
 * Inso\Els\Client into your own services to log explicitly as well.
 */
