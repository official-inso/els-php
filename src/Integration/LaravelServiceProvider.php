<?php

declare(strict_types=1);

namespace Inso\Els\Integration;

use Illuminate\Support\ServiceProvider;
use Inso\Els\Client;

/**
 * Laravel service provider. Registers a singleton {@see Client} from
 * `config('els')` (or the `ELS_*` env vars) and binds it as `els`.
 *
 * Register in `config/app.php` providers, then forward exceptions from
 * `App\Exceptions\Handler::report()`:
 *
 *     public function report(\Throwable $e): void {
 *         if (app()->bound('els')) { app('els')->captureException($e); }
 *         parent::report($e);
 *     }
 *
 * Requires laravel/framework (declared in composer "suggest", not a hard dep).
 */
final class LaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('els', static function ($app): Client {
            /** @var array<string,mixed> $config */
            $config = (array) ($app['config']['els'] ?? []);
            $config['apiKey'] ??= (string) (getenv('ELS_API_KEY') ?: '');
            $config['appSlug'] ??= (string) (getenv('ELS_APP_SLUG') ?: '');
            $config['deploymentEnv'] ??= (string) ($app['config']['app']['env'] ?? 'production');
            return new Client($config);
        });
        $this->app->alias('els', Client::class);
    }

    public function boot(): void
    {
        // No-op: capture is wired from the application's exception handler.
    }

    /** @return array<int,string> */
    public function provides(): array
    {
        return ['els', Client::class];
    }
}
