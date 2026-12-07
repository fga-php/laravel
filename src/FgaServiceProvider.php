<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga\AccessFilter;
use Fga\ActionSearcher;
use Fga\Evaluator;
use Fga\Exception\UnsupportedOperation;
use Fga\Expander;
use Fga\Explainer;
use Fga\ResourceSearcher;
use Fga\SubjectSearcher;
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
 * Registers the FGA driver manager, default evaluator bindings, gates, and
 * the generic Artisan commands.
 */
final class FgaServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/fga.php', 'fga');

        $this->app->singleton(FgaManager::class, static fn(Application $app): FgaManager => new FgaManager($app));
        $this->app->alias(Evaluator::class, 'fga');

        $this->app->bind(Evaluator::class, static fn(Application $app): Evaluator => $app->make(
            FgaManager::class,
        )->driver());

        $this->bindCapability(SubjectSearcher::class);
        $this->bindCapability(ResourceSearcher::class);
        $this->bindCapability(ActionSearcher::class);
        $this->bindCapability(Explainer::class);
        $this->bindCapability(Expander::class);
        $this->bindCapability(AccessFilter::class);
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
                Commands\SearchResourcesCommand::class,
                Commands\SearchSubjectsCommand::class,
            ]);
        }
    }

    /**
     * @param class-string $interface
     */
    private function bindCapability(string $interface): void
    {
        $this->app->bind($interface, static function (Application $app) use ($interface): object {
            $evaluator = $app->make(Evaluator::class);

            if (!$evaluator instanceof $interface) {
                throw UnsupportedOperation::create($interface, $evaluator::class . ' does not implement it.');
            }

            return $evaluator;
        });
    }

    private function registerGates(): void
    {
        $gates = $this->app->make(Repository::class)->get('fga.gates', []);

        if (!is_array($gates)) {
            return;
        }

        foreach ($gates as $ability => $action) {
            if (!is_string($ability) || !is_string($action)) {
                continue;
            }

            Gate::define($ability, static fn(Authenticatable $user, mixed $model = null): bool => app(
                FgaManager::class,
            )->allows($user, $action, $model));
        }
    }
}
