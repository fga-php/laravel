<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Evaluation\Decision;
use Fga\Evaluation\EvaluationRequest;
use Fga\Evaluation\EvaluationsRequest;
use Fga\Evaluation\EvaluationsResult;
use Fga\Evaluator;
use NoDiscard;
use Override;

final class EvaluatorOnly implements Evaluator
{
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
}
