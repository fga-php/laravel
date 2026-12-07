<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Evaluation\Decision;
use Fga\Evaluation\EvaluationRequest;
use Fga\Evaluation\EvaluationsRequest;
use Fga\Evaluation\EvaluationsResult;
use Fga\Evaluator;
use Fga\ResourceSearcher;
use Fga\Search\ResourceSearchRequest;
use Fga\Search\ResourceSearchResult;
use NoDiscard;
use Override;

final readonly class SearchOnlyEvaluator implements Evaluator, ResourceSearcher
{
    public function __construct(
        private ResourceSearchResult $result,
    ) {}

    #[NoDiscard]
    #[Override]
    public function evaluate(EvaluationRequest $request): Decision
    {
        return new Decision(false);
    }

    #[NoDiscard]
    #[Override]
    public function evaluateAll(EvaluationsRequest $request): EvaluationsResult
    {
        return new EvaluationsResult([]);
    }

    #[Override]
    public function searchResources(ResourceSearchRequest $request): ResourceSearchResult
    {
        return $this->result;
    }
}
