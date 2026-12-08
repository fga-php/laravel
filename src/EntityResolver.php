<?php

declare(strict_types=1);

namespace Fga\Laravel;

use Fga;
use Fga\Action\Action;
use Fga\Resource\Resource;
use Fga\Resource\ResourceType;
use Fga\Subject\Subject;
use Fga\Subject\SubjectType;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Psl\Type;

use function call_user_func;
use function class_basename;
use function is_callable;
use function is_string;

/**
 * Resolve application models and strings to FGA entities.
 *
 * @internal
 */
final readonly class EntityResolver
{
    public function __construct(
        private Repository $config,
    ) {}

    public function subject(Authenticatable|Model|Subject|string $subject): Subject
    {
        if ($subject instanceof Subject) {
            return $subject;
        }

        if (is_string($subject)) {
            return Fga\Subject\parse($subject);
        }

        if ($subject instanceof Model) {
            $resolver = [$subject, 'fgaSubject'];

            if (is_callable($resolver)) {
                $resolved = call_user_func($resolver);

                if ($resolved instanceof Subject) {
                    return $resolved;
                }
            }

            return Fga\Subject\of($this->modelType($subject), (string) $subject->getKey());
        }

        $type = $this->config->get('fga.subject_type', 'user');

        return Fga\Subject\of(is_string($type) ? $type : 'user', (string) $subject->getAuthIdentifier());
    }

    public function resource(mixed $resource): Resource
    {
        if ($resource instanceof Resource) {
            return $resource;
        }

        if (is_string($resource)) {
            return Fga\Resource\parse($resource);
        }

        if ($resource instanceof Model) {
            $resolver = [$resource, 'fgaResource'];

            if (is_callable($resolver)) {
                $resolved = call_user_func($resolver);

                if ($resolved instanceof Resource) {
                    return $resolved;
                }
            }

            return Fga\Resource\of($this->modelType($resource), (string) $resource->getKey());
        }

        throw new InvalidArgumentException(
            'An FGA resource must be an Fga\\Resource\\Resource, an Eloquent model, or a "type:id" string.',
        );
    }

    public function action(Action|string $action): Action
    {
        return is_string($action) ? Fga\Action\of($action) : $action;
    }

    public function subjectType(SubjectType|string $subjectType): SubjectType
    {
        return is_string($subjectType) ? Fga\Subject\type($subjectType) : $subjectType;
    }

    public function resourceType(ResourceType|string $resourceType): ResourceType
    {
        return is_string($resourceType) ? Fga\Resource\type($resourceType) : $resourceType;
    }

    /**
     * @return non-empty-string
     */
    private function modelType(Model $model): string
    {
        $resolver = [$model, 'fgaType'];

        if (is_callable($resolver)) {
            $type = call_user_func($resolver);

            if (is_string($type) && $type !== '') {
                return $type;
            }
        }

        return Type\non_empty_string()->assert(Str::snake(class_basename($model)));
    }
}
