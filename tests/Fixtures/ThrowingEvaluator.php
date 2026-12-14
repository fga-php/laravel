<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Evaluation\Batch\BatchRequest;
use Fga\Evaluation\Batch\BatchResult;
use Fga\Evaluation\Decision;
use Fga\Evaluation\EvaluationRequest;
use Fga\Evaluator;
use NoDiscard;
use Override;
use RuntimeException;

final class ThrowingEvaluator implements Evaluator
{
    #[NoDiscard]
    #[Override]
    public function evaluate(EvaluationRequest $request): Decision
    {
        throw new RuntimeException('FGA unavailable.');
    }

    #[NoDiscard]
    #[Override]
    public function evaluateAll(BatchRequest $request): BatchResult
    {
        throw new RuntimeException('FGA unavailable.');
    }
}
