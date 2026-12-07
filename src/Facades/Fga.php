<?php

declare(strict_types=1);

namespace Fga\Laravel\Facades;

use Fga\Access\AccessSet;
use Fga\Check\CheckRequest;
use Fga\Check\ContextualTuple;
use Fga\Checker;
use Fga\Laravel\FgaManager;
use Fga\ListResult\ListResult;
use Fga\ObjectRef\ObjectRef;
use Fga\Page\Page;
use Fga\Testing\FakeChecker;
use Fga\Trace\Trace;
use Fga\UsersetTree\UsersetTree;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static Checker checker(?string $driver = null)
 * @method static Checker driver(string|null $driver = null)
 * @method static string getDefaultDriver()
 * @method static FgaManager extend(string $driver, \Closure $callback)
 * @method static bool check(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, mixed $object, list<ContextualTuple> $contextualTuples = [])
 * @method static array<int, bool> checkBulk(list<CheckRequest> $requests, list<ContextualTuple> $contextualTuples = [])
 * @method static ListResult listObjects(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, string $objectType, ?Page $page = null, list<ContextualTuple> $contextualTuples = [])
 * @method static ListResult listSubjects(mixed $object, string $relation, string $subjectType, ?Page $page = null, list<ContextualTuple> $contextualTuples = [])
 * @method static Trace explain(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, mixed $object, ?int $maxNodes = null)
 * @method static UsersetTree expand(mixed $object, string $relation, ?string $subjectType = null, ?int $maxLeaf = null)
 * @method static AccessSet accessSet(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, string $objectType)
 * @method static ObjectRef object(mixed $object)
 * @method static ObjectRef subject(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject)
 * @method static FakeChecker fake(?FakeChecker $fake = null)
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
