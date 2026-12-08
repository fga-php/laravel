<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga;
use Fga\Access\AccessSet;
use Fga\AccessFilter;
use Fga\Action\Action;
use Fga\ActionSearcher;
use Fga\Evaluation\Decision;
use Fga\Evaluation\Evaluation;
use Fga\Evaluation\EvaluationsResult;
use Fga\Evaluation\EvaluationsSemantic;
use Fga\Evaluator;
use Fga\Exception\UnsupportedOperation;
use Fga\Expander;
use Fga\Explainer;
use Fga\Laravel\Exceptions\ConfigurationException;
use Fga\Options\RequestOptions;
use Fga\Page\PageRequest;
use Fga\Resource\Resource;
use Fga\Resource\ResourceType;
use Fga\ResourceSearcher;
use Fga\Search\ActionSearchResult;
use Fga\Search\ResourceSearchResult;
use Fga\Search\SubjectSearchResult;
use Fga\Subject\Subject;
use Fga\Subject\SubjectType;
use Fga\SubjectSearcher;
use Fga\Testing\FakeEvaluator;
use Fga\Trace\Trace;
use Fga\UsersetTree\UsersetTree;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Manager;
use NoDiscard;

use function array_key_exists;
use function is_array;
use function is_string;
use function sprintf;

/**
 * The application-facing FGA entry point used by the Fga facade.
 */
final class FgaManager extends Manager
{
    private ?EntityResolver $entities = null;

    /**
     * @return non-empty-string
     */
    public function getDefaultDriver(): string
    {
        $driver = $this->config->get('fga.default', 'melange');

        return is_string($driver) && $driver !== '' ? $driver : 'melange';
    }

    public function driver($driver = null): Evaluator
    {
        $evaluator = parent::driver($driver);

        if (!$evaluator instanceof Evaluator) {
            throw ConfigurationException::create('The FGA driver did not resolve to a Fga\\Evaluator instance.');
        }

        return $evaluator;
    }

    /**
     * @param array<string, mixed> $context
     */
    #[NoDiscard]
    public function evaluate(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        mixed $resource,
        array $context = [],
        ?RequestOptions $options = null,
    ): Decision {
        if ($resource === null) {
            return new Decision(false);
        }

        return $this->driver()->evaluate(Fga\Evaluation\request(
            $this->subject($subject),
            $this->action($action),
            $this->resource($resource),
            $context,
            $options ?? new RequestOptions(),
        ));
    }

    /**
     * @param array<string, mixed> $context
     */
    #[NoDiscard]
    public function allows(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        mixed $resource,
        array $context = [],
        ?RequestOptions $options = null,
    ): bool {
        return $this->evaluate($subject, $action, $resource, $context, $options)->decision;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function evaluation(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        Model|Resource|string $resource,
        array $context = [],
    ): Evaluation {
        return Fga\Evaluation\of(
            $this->subject($subject),
            $this->action($action),
            $this->resource($resource),
            $context,
        );
    }

    /**
     * @param list<Evaluation> $evaluations
     */
    #[NoDiscard]
    public function evaluateAll(
        array $evaluations,
        ?RequestOptions $options = null,
        EvaluationsSemantic $semantic = EvaluationsSemantic::ExecuteAll,
    ): EvaluationsResult {
        return $this->driver()->evaluateAll(Fga\Evaluation\batch(
            $evaluations,
            $options ?? new RequestOptions(),
            $semantic,
        ));
    }

    /**
     * @param array<string, mixed> $context
     */
    public function searchSubjects(
        SubjectType|string $subjectType,
        Action|string $action,
        Model|Resource|string $resource,
        array $context = [],
        ?RequestOptions $options = null,
        ?PageRequest $page = null,
    ): SubjectSearchResult {
        return $this->subjectSearcher()->searchSubjects(Fga\Search\subject_request(
            $this->subjectType($subjectType),
            $this->action($action),
            $this->resource($resource),
            $context,
            $options ?? new RequestOptions(),
            $page,
        ));
    }

    /**
     * @param array<string, mixed> $context
     */
    public function searchResources(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        ResourceType|string $resourceType,
        array $context = [],
        ?RequestOptions $options = null,
        ?PageRequest $page = null,
    ): ResourceSearchResult {
        return $this->resourceSearcher()->searchResources(Fga\Search\resource_request(
            $this->subject($subject),
            $this->action($action),
            $this->resourceType($resourceType),
            $context,
            $options ?? new RequestOptions(),
            $page,
        ));
    }

    /**
     * @param array<string, mixed> $context
     */
    public function searchActions(
        Authenticatable|Model|Subject|string $subject,
        Model|Resource|string $resource,
        array $context = [],
        ?RequestOptions $options = null,
        ?PageRequest $page = null,
    ): ActionSearchResult {
        return $this->actionSearcher()->searchActions(Fga\Search\action_request(
            $this->subject($subject),
            $this->resource($resource),
            $context,
            $options ?? new RequestOptions(),
            $page,
        ));
    }

    public function explain(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        Model|Resource|string $resource,
        ?int $maxNodes = null,
    ): Trace {
        return $this->explainer()->explain(
            Fga\Evaluation\request($this->subject($subject), $this->action($action), $this->resource($resource)),
            $maxNodes,
        );
    }

    public function expand(
        Model|Resource|string $resource,
        Action|string $action,
        ?string $subjectType = null,
        ?int $maxLeaf = null,
        ?RequestOptions $options = null,
    ): UsersetTree {
        return $this->expander()->expand(Fga\Expand\request(
            $this->resource($resource),
            $this->action($action),
            $subjectType,
            $maxLeaf,
            $options ?? new RequestOptions(),
        ));
    }

    public function accessSet(
        Authenticatable|Model|Subject|string $subject,
        Action|string $action,
        ResourceType|string $resourceType,
        ?RequestOptions $options = null,
    ): AccessSet {
        return $this->accessFilter()->accessSet(
            $this->subject($subject),
            $this->action($action),
            $this->resourceType($resourceType),
            $options ?? new RequestOptions(),
        );
    }

    public function subject(Authenticatable|Model|Subject|string $subject): Subject
    {
        return $this->entities()->subject($subject);
    }

    public function resource(mixed $resource): Resource
    {
        return $this->entities()->resource($resource);
    }

    public function action(Action|string $action): Action
    {
        return $this->entities()->action($action);
    }

    public function subjectType(SubjectType|string $subjectType): SubjectType
    {
        return $this->entities()->subjectType($subjectType);
    }

    public function resourceType(ResourceType|string $resourceType): ResourceType
    {
        return $this->entities()->resourceType($resourceType);
    }

    public function fake(?FakeEvaluator $fake = null): FakeEvaluator
    {
        $fake ??= new FakeEvaluator();
        $this->drivers[$this->getDefaultDriver()] = $fake;

        return $fake;
    }

    protected function createDriver($driver): Evaluator
    {
        $config = $this->config->get('fga.drivers.' . $driver);

        if (!is_array($config)) {
            throw ConfigurationException::create(sprintf('The FGA driver [%s] is not configured.', $driver));
        }

        $name = $config['driver'] ?? $driver;

        if (!is_string($name)) {
            throw ConfigurationException::create(sprintf('The FGA driver [%s] has an invalid driver name.', $driver));
        }

        if (!array_key_exists($name, $this->customCreators)) {
            throw ConfigurationException::create(sprintf(
                'The FGA driver [%s] is not supported. Install its Laravel package or register it with Fga::extend().',
                $name,
            ));
        }

        $evaluator = $this->customCreators[$name]($this->container, $config);

        if (!$evaluator instanceof Evaluator) {
            throw ConfigurationException::create(sprintf(
                'The FGA driver [%s] did not resolve to a Fga\\Evaluator instance.',
                $name,
            ));
        }

        return $evaluator;
    }

    private function subjectSearcher(): SubjectSearcher
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof SubjectSearcher) {
            throw UnsupportedOperation::create(
                'searchSubjects',
                $evaluator::class . ' does not implement Fga\\SubjectSearcher.',
            );
        }

        return $evaluator;
    }

    private function resourceSearcher(): ResourceSearcher
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof ResourceSearcher) {
            throw UnsupportedOperation::create(
                'searchResources',
                $evaluator::class . ' does not implement Fga\\ResourceSearcher.',
            );
        }

        return $evaluator;
    }

    private function actionSearcher(): ActionSearcher
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof ActionSearcher) {
            throw UnsupportedOperation::create(
                'searchActions',
                $evaluator::class . ' does not implement Fga\\ActionSearcher.',
            );
        }

        return $evaluator;
    }

    private function explainer(): Explainer
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof Explainer) {
            throw UnsupportedOperation::create('explain', $evaluator::class . ' does not implement Fga\\Explainer.');
        }

        return $evaluator;
    }

    private function expander(): Expander
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof Expander) {
            throw UnsupportedOperation::create('expand', $evaluator::class . ' does not implement Fga\\Expander.');
        }

        return $evaluator;
    }

    private function accessFilter(): AccessFilter
    {
        $evaluator = $this->driver();

        if (!$evaluator instanceof AccessFilter) {
            throw UnsupportedOperation::create(
                'accessSet',
                $evaluator::class . ' does not implement Fga\\AccessFilter.',
            );
        }

        return $evaluator;
    }

    private function entities(): EntityResolver
    {
        return $this->entities ??= new EntityResolver($this->config);
    }
}
