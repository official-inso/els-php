<?php

declare(strict_types=1);

/**
 * Интеграция с Laravel (справочный сниппет — не запускается отдельно).
 *
 * 1) Зарегистрируйте провайдер в bootstrap/providers.php (или config/app.php):
 *
 *      Inso\Els\Integration\LaravelServiceProvider::class,
 *
 * 2) config/els.php:
 *
 *      return [
 *          'apiKey'        => env('ELS_API_KEY'),
 *          'appSlug'       => env('ELS_APP_SLUG', 'laravel-app'),
 *          'deploymentEnv' => env('APP_ENV') === 'production' ? 'PRODUCTION' : 'DEV',
 *          'appVersion'    => env('APP_VERSION'),
 *      ];
 *
 * 3) Пробросьте исключения из обработчика приложения
 *    (Laravel 11 — bootstrap/app.php withExceptions, либо App\Exceptions\Handler):
 *
 *      ->withExceptions(function (Exceptions $exceptions) {
 *          $exceptions->report(function (Throwable $e) {
 *              if (app()->bound('els')) {
 *                  app('els')->captureException($e);
 *              }
 *          });
 *      });
 *
 * 4) Используйте биндинг контейнера где угодно:
 *
 *      app('els')->info('cron завершён', ['meta' => ['rows' => 120]]);
 */
