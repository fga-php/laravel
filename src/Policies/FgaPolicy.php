<?php

declare(strict_types=1);

namespace Fga\Laravel\Policies;

use Fga\Laravel\FgaManager;
use Fga\ObjectRef\ObjectRef;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

use function app;

/**
 * A small base class for policies that delegate their abilities to FGA.
 *
 * Policy methods stay explicit and Laravel-idiomatic:
 *
 *     public function view(User $user, Document $document): bool
 *     {
 *         return $this->allows($user, 'can_read', $document);
 *     }
 */
abstract class FgaPolicy
{
    protected function allows(Authenticatable $user, string $relation, Model|ObjectRef $object): bool
    {
        return app(FgaManager::class)->check($user, $relation, $object);
    }
}
