<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Laravel\Concerns\HasFgaIdentity;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Override;

final class User extends Authenticatable
{
    use HasFgaIdentity;

    #[Override]
    protected $table = 'users';

    #[Override]
    protected $guarded = [];

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $keyType = 'string';
}
