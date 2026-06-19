<?php

declare(strict_types=1);

/**
 * Laravel integration (reference snippet — not runnable standalone).
 *
 * 1) Register the provider in bootstrap/providers.php (or config/app.php):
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
 * 3) Forward exceptions from the application's exception handler
 *    (Laravel 11 — bootstrap/app.php withExceptions, or App\Exceptions\Handler):
 *
 *      ->withExceptions(function (Exceptions $exceptions) {
 *          $exceptions->report(function (Throwable $e) {
 *              if (app()->bound('els')) {
 *                  app('els')->captureException($e);
 *              }
 *          });
 *      });
 *
 * 4) Use the container binding anywhere:
 *
 *      app('els')->info('cron finished', ['meta' => ['rows' => 120]]);
 */
