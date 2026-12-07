<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga\AccessFilter;
use Fga\Checker;
use Fga\Exception\UnsupportedOperation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Override;

use function app;
use function config_path;
use function is_array;
use function is_string;

/**
 * Registers the FGA driver manager, default checker bindings, gates, and
 * the generic Artisan commands.
 */
final class FgaServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/fga.php', 'fga');

        $this->app->singleton(FgaManager::class, static fn(Application $app): FgaManager => new FgaManager($app));
        $this->app->alias(Checker::class, 'fga');

        $this->app->bind(Checker::class, static fn(Application $app): Checker => $app->make(
            FgaManager::class,
        )->checker());

        $this->app->bind(AccessFilter::class, static function (Application $app): AccessFilter {
            $checker = $app->make(Checker::class);

            if (!$checker instanceof AccessFilter) {
                throw UnsupportedOperation::create('AccessFilter', $checker::class . ' does not implement it.');
            }

            return $checker;
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/fga.php' => config_path('fga.php'),
        ], 'fga-config');

        $this->registerGates();

        if ($this->app->runningInConsole()) {
            $this->commands([
                Commands\CheckCommand::class,
                Commands\ExplainCommand::class,
                Commands\ListObjectsCommand::class,
                Commands\ListSubjectsCommand::class,
            ]);
        }
    }

    private function registerGates(): void
    {
        $gates = $this->app->make(Repository::class)->get('fga.gates', []);

        if (!is_array($gates)) {
            return;
        }

        foreach ($gates as $ability => $relation) {
            if (!is_string($ability) || !is_string($relation)) {
                continue;
            }

            Gate::define($ability, static fn(Authenticatable $user, mixed $model = null): bool => app(
                FgaManager::class,
            )->check($user, $relation, $model));
        }
    }
}
