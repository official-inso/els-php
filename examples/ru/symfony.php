<?php

declare(strict_types=1);

/**
 * Интеграция с Symfony (справочный сниппет — не запускается отдельно).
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
 * Слушатель захватывает каждое kernel.exception с контекстом запроса. Внедряйте
 * Inso\Els\Client в свои сервисы, чтобы логировать и явно.
 */
