<?php

declare(strict_types=1);

namespace Fga\Laravel\Facades;

use Fga\Access\AccessSet;
use Fga\Action\Action;
use Fga\Evaluation\Decision;
use Fga\Evaluation\Evaluation;
use Fga\Evaluation\EvaluationsResult;
use Fga\Evaluation\EvaluationsSemantic;
use Fga\Evaluator;
use Fga\Laravel\FgaManager;
use Fga\Options\RequestOptions;
use Fga\Page\PageRequest;
use Fga\Resource\Resource;
use Fga\Resource\ResourceType;
use Fga\Search\ActionSearchResult;
use Fga\Search\ResourceSearchResult;
use Fga\Search\SubjectSearchResult;
use Fga\Subject\Subject;
use Fga\Subject\SubjectType;
use Fga\Testing\FakeEvaluator;
use Fga\Trace\Trace;
use Fga\UsersetTree\UsersetTree;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static Evaluator driver(string|null $driver = null)
 * @method static non-empty-string getDefaultDriver()
 * @method static FgaManager extend(string $driver, \Closure $callback)
 * @method static Decision evaluate(Authenticatable|Model|Subject|string $subject, Action|string $action, Model|Resource|string|null $resource, array<string, mixed> $context = [], ?RequestOptions $options = null)
 * @method static bool allows(Authenticatable|Model|Subject|string $subject, Action|string $action, Model|Resource|string|null $resource, array<string, mixed> $context = [], ?RequestOptions $options = null)
 * @method static Evaluation evaluation(Authenticatable|Model|Subject|string $subject, Action|string $action, Model|Resource|string $resource, array<string, mixed> $context = [])
 * @method static EvaluationsResult evaluateAll(list<Evaluation> $evaluations, ?RequestOptions $options = null, EvaluationsSemantic $semantic = EvaluationsSemantic::ExecuteAll)
 * @method static SubjectSearchResult searchSubjects(SubjectType|string $subjectType, Action|string $action, Model|Resource|string $resource, array<string, mixed> $context = [], ?RequestOptions $options = null, ?PageRequest $page = null)
 * @method static ResourceSearchResult searchResources(Authenticatable|Model|Subject|string $subject, Action|string $action, ResourceType|string $resourceType, array<string, mixed> $context = [], ?RequestOptions $options = null, ?PageRequest $page = null)
 * @method static ActionSearchResult searchActions(Authenticatable|Model|Subject|string $subject, Model|Resource|string $resource, array<string, mixed> $context = [], ?RequestOptions $options = null, ?PageRequest $page = null)
 * @method static Trace explain(Authenticatable|Model|Subject|string $subject, Action|string $action, Model|Resource|string $resource, ?int $maxNodes = null)
 * @method static UsersetTree expand(Model|Resource|string $resource, Action|string $action, ?string $subjectType = null, ?int $maxLeaf = null, ?RequestOptions $options = null)
 * @method static AccessSet accessSet(Authenticatable|Model|Subject|string $subject, Action|string $action, ResourceType|string $resourceType, ?RequestOptions $options = null)
 * @method static Subject subject(Authenticatable|Model|Subject|string $subject)
 * @method static Resource resource(Model|Resource|string $resource)
 * @method static Action action(Action|string $action)
 * @method static SubjectType subjectType(SubjectType|string $subjectType)
 * @method static ResourceType resourceType(ResourceType|string $resourceType)
 * @method static FakeEvaluator fake(?FakeEvaluator $fake = null)
 *
 * @see FgaManager
 */
final class Fga extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return FgaManager::class;
    }
}
