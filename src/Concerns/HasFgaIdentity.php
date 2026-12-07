<?php

declare(strict_types=1);

namespace Fga\Laravel\Concerns;

use Fga;
use Fga\Laravel\FgaManager;
use Fga\ObjectRef\ObjectRef;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
    public function fgaObject(): ObjectRef
    {
        return Fga\ObjectRef\of($this->fgaType(), (string) $this->getKey());
    }

    public function fgaType(): string
    {
        return Str::snake(class_basename($this));
    }

    /**
     * @param Builder<Model> $query
     * @return Builder<Model>
     */
    public function scopeAccessibleBy(
        Builder $query,
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
    ): Builder {
        $set = app(FgaManager::class)->accessSet($subject, $relation, $this->fgaType());
        $model = $query->getModel();
        $column = $model->qualifyColumn($model->getKeyName());

        return $query->whereRaw(DB::raw(sprintf('%s::text IN (%s)', $column, $set->sql)), $set->bindings);
    }
}
