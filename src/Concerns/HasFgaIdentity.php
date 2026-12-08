<?php

declare(strict_types=1);

namespace Fga\Laravel\Concerns;

use Fga;
use Fga\AccessFilter;
use Fga\Exception\UnsupportedOperation;
use Fga\Laravel\FgaManager;
use Fga\Page\PageRequest;
use Fga\Resource\Resource;
use Fga\ResourceSearcher;
use Fga\Subject\Subject;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Psl\Type;

use function app;
use function class_basename;
use function sprintf;

/**
 * Give an Eloquent model an FGA identity and an access-filtering scope.
 *
 * @mixin Model
 */
trait HasFgaIdentity
{
    public function fgaSubject(): Subject
    {
        return Fga\Subject\of($this->fgaType(), (string) $this->getKey());
    }

    public function fgaResource(): Resource
    {
        return Fga\Resource\of($this->fgaType(), (string) $this->getKey());
    }

    /**
     * @return non-empty-string
     */
    public function fgaType(): string
    {
        return Type\non_empty_string()->assert(Str::snake(class_basename($this)));
    }

    /**
     * @template TModel of Model
     * @param Builder<TModel> $query
     * @return Builder<TModel>
     */
    public function scopeAccessibleBy(
        Builder $query,
        Authenticatable|Model|Subject|string $subject,
        string $action,
    ): Builder {
        $manager = app(FgaManager::class);
        $evaluator = $manager->driver();
        $resolvedSubject = $manager->subject($subject);
        $resolvedAction = $manager->action($action);
        $resourceType = Fga\Resource\type($this->fgaType());
        $model = $query->getModel();
        $column = $model->qualifyColumn($model->getKeyName());

        if ($evaluator instanceof AccessFilter) {
            $set = $evaluator->accessSet($resolvedSubject, $resolvedAction, $resourceType);

            return $query->whereRaw(DB::raw(sprintf('%s::text IN (%s)', $column, $set->sql)), $set->bindings);
        }

        if ($evaluator instanceof ResourceSearcher) {
            $ids = [];
            $page = null;

            do {
                $result = $evaluator->searchResources(Fga\Search\resource_request(
                    $resolvedSubject,
                    $resolvedAction,
                    $resourceType,
                    page: $page,
                ));

                foreach ($result->results as $resource) {
                    $ids[] = $resource->id;
                }

                $next = $result->page?->nextCursor;
                $page = $next !== null && $next !== '' ? new PageRequest(cursor: $next) : null;
            } while ($page !== null);

            return $query->whereIn($column, $ids);
        }

        throw UnsupportedOperation::create(
            'accessibleBy',
            $evaluator::class . ' implements neither Fga\\AccessFilter nor Fga\\ResourceSearcher.',
        );
    }
}
