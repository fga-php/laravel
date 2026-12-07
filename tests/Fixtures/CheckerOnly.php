<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Check\CheckRequest;
use Fga\Check\ContextualTuple;
use Fga\Checker;
use Fga\ListResult\ListResult;
use Fga\ObjectRef\ObjectRef;
use Fga\Page\Page;
use Fga\Trace\Trace;
use Fga\UsersetTree\UsersetTree;
use NoDiscard;
use Override;

final class CheckerOnly implements Checker
{
    #[NoDiscard]
    #[Override]
    public function check(ObjectRef $subject, string $relation, ObjectRef $object, array $contextualTuples = []): bool
    {
        return false;
    }

    /**
     * @param list<CheckRequest> $requests
     * @param list<ContextualTuple> $contextualTuples
     * @return array<int, bool>
     */
    #[NoDiscard]
    #[Override]
    public function checkBulk(array $requests, array $contextualTuples = []): array
    {
        return [];
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    #[Override]
    public function listObjects(
        ObjectRef $subject,
        string $relation,
        string $objectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return new ListResult([]);
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    #[Override]
    public function listSubjects(
        ObjectRef $object,
        string $relation,
        string $subjectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return new ListResult([]);
    }

    #[Override]
    public function explain(ObjectRef $subject, string $relation, ObjectRef $object, ?int $maxNodes = null): Trace
    {
        return new Trace((string) $object, $relation, (string) $subject);
    }

    #[Override]
    public function expand(
        ObjectRef $object,
        string $relation,
        ?string $subjectType = null,
        ?int $maxLeaf = null,
    ): UsersetTree {
        return new UsersetTree();
    }
}
