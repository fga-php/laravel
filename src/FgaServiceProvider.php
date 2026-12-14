<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga;
use Fga\AccessFilter;
use Fga\ActionSearcher;
use Fga\Evaluator;
use Fga\Exception\UnsupportedOperation;
use Fga\Expander;
use Fga\Explainer;
use Fga\Resource\Resource;
use Fga\ResourceSearcher;
use Fga\SubjectSearcher;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Override;

use function config_path;
use function is_callable;
use function is_string;
use function str_contains;

/**
 * Registers the FGA driver manager, default evaluator bindings, gate
 * interception, and the generic Artisan commands.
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

        $this->registerGateInterception();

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

    private function registerGateInterception(): void
    {
        if ($this->app->make(Repository::class)->get('fga.gate_interception', true) === false) {
            return;
        }

        Gate::before(function (?Authenticatable $user, string $ability, array $arguments): ?bool {
            if (Gate::has($ability)) {
                return null;
            }

            $resource = $this->resolveResource($arguments[0] ?? null, $ability);

            if ($resource === null) {
                return null;
            }

            $subject = $user ?? Fga\Subject\wildcard($this->subjectType());

            return $this->app->make(FgaManager::class)->allows($subject, $ability, $resource) ? true : null;
        });
    }

    private function resolveResource(mixed $resource, string $ability): Model|Resource|null
    {
        if ($resource instanceof Model) {
            if (
                $resource->getKey() === null
                || $resource->getKey() === ''
                || $this->policyHandles($resource, $ability)
            ) {
                return null;
            }

            return $resource;
        }

        if ($resource instanceof Resource) {
            return $resource;
        }

        if (!is_string($resource)) {
            return null;
        }

        try {
            return Fga\Resource\parse($resource);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function policyHandles(Model $model, string $ability): bool
    {
        $policy = Gate::getPolicyFor($model);

        if ($policy === null) {
            return false;
        }

        $method = str_contains($ability, '-') ? Str::camel($ability) : $ability;

        return is_callable([$policy, $method]);
    }

    private function subjectType(): string
    {
        $type = $this->app->make(Repository::class)->get('fga.subject_type', 'user');

        return is_string($type) && $type !== '' ? $type : 'user';
    }
}
