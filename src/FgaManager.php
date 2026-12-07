<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga;
use Fga\Access\AccessSet;
use Fga\AccessFilter;
use Fga\Check\CheckRequest;
use Fga\Check\ContextualTuple;
use Fga\Checker;
use Fga\Exception\UnsupportedOperation;
use Fga\Laravel\Exceptions\ConfigurationException;
use Fga\ListResult\ListResult;
use Fga\ObjectRef\ObjectRef;
use Fga\Page\Page;
use Fga\Testing\FakeChecker;
use Fga\Trace\Trace;
use Fga\UsersetTree\UsersetTree;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use InvalidArgumentException;
use NoDiscard;

use function array_key_exists;
use function call_user_func;
use function class_basename;
use function is_array;
use function is_callable;
use function is_string;
use function sprintf;

/**
 * The application-facing FGA entry point used by the Fga facade.
 */
final class FgaManager extends Manager
{
    public function getDefaultDriver(): string
    {
        $driver = $this->config->get('fga.default', 'melange');

        return is_string($driver) ? $driver : 'melange';
    }

    public function driver($driver = null): Checker
    {
        $checker = parent::driver($driver);

        if (!$checker instanceof Checker) {
            throw ConfigurationException::create('The FGA driver did not resolve to a Fga\\Checker instance.');
        }

        return $checker;
    }

    public function checker(?string $driver = null): Checker
    {
        return $this->driver($driver);
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    #[NoDiscard]
    public function check(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        mixed $object,
        array $contextualTuples = [],
    ): bool {
        if ($object === null) {
            return false;
        }

        return $this->checker()->check($this->subject($subject), $relation, $this->object($object), $contextualTuples);
    }

    /**
     * @param list<CheckRequest> $requests
     * @param list<ContextualTuple> $contextualTuples
     * @return array<int, bool>
     */
    #[NoDiscard]
    public function checkBulk(array $requests, array $contextualTuples = []): array
    {
        return $this->checker()->checkBulk($requests, $contextualTuples);
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    public function listObjects(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        string $objectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return $this->checker()->listObjects(
            $this->subject($subject),
            $relation,
            $objectType,
            $page,
            $contextualTuples,
        );
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    public function listSubjects(
        mixed $object,
        string $relation,
        string $subjectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return $this->checker()->listSubjects(
            $this->object($object),
            $relation,
            $subjectType,
            $page,
            $contextualTuples,
        );
    }

    public function explain(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        mixed $object,
        ?int $maxNodes = null,
    ): Trace {
        return $this->checker()->explain($this->subject($subject), $relation, $this->object($object), $maxNodes);
    }

    public function expand(
        mixed $object,
        string $relation,
        ?string $subjectType = null,
        ?int $maxLeaf = null,
    ): UsersetTree {
        return $this->checker()->expand($this->object($object), $relation, $subjectType, $maxLeaf);
    }

    public function accessSet(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        string $objectType,
    ): AccessSet {
        $checker = $this->checker();

        if (!$checker instanceof AccessFilter) {
            throw UnsupportedOperation::create('accessSet', $checker::class . ' does not implement Fga\\AccessFilter.');
        }

        return $checker->accessSet($this->subject($subject), $relation, $objectType);
    }

    public function object(mixed $object): ObjectRef
    {
        if ($object instanceof ObjectRef) {
            return $object;
        }

        if (is_string($object)) {
            return Fga\ObjectRef\parse($object);
        }

        if ($object instanceof Model) {
            $resolver = [$object, 'fgaObject'];

            if (is_callable($resolver)) {
                $resolved = call_user_func($resolver);

                if ($resolved instanceof ObjectRef) {
                    return $resolved;
                }
            }

            return Fga\ObjectRef\of(Str::snake(class_basename($object)), (string) $object->getKey());
        }

        throw new InvalidArgumentException(
            'An FGA object must be an Fga\\ObjectRef\\ObjectRef, an Eloquent model, or a "type:id" string.',
        );
    }

    public function subject(Authenticatable|Model|ObjectRef|string $subject): ObjectRef
    {
        if ($subject instanceof ObjectRef) {
            return $subject;
        }

        if ($subject instanceof Model) {
            return $this->object($subject);
        }

        if (is_string($subject)) {
            return Fga\ObjectRef\parse($subject);
        }

        $type = $this->config->get('fga.subject_type', 'user');

        return Fga\ObjectRef\of(is_string($type) ? $type : 'user', (string) $subject->getAuthIdentifier());
    }

    public function fake(?FakeChecker $fake = null): FakeChecker
    {
        $fake ??= new FakeChecker();
        $this->drivers[$this->getDefaultDriver()] = $fake;

        return $fake;
    }

    protected function createDriver($driver): Checker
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

        $checker = $this->customCreators[$name]($this->container, $config);

        if (!$checker instanceof Checker) {
            throw ConfigurationException::create(sprintf(
                'The FGA driver [%s] did not resolve to a Fga\\Checker instance.',
                $name,
            ));
        }

        return $checker;
    }
}
