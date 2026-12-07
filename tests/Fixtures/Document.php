<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

use Fga\Laravel\Concerns\HasFgaIdentity;
use Illuminate\Database\Eloquent\Model;
use Override;

final class Document extends Model
{
    use HasFgaIdentity;

    #[Override]
    protected $table = 'documents';

    #[Override]
    protected $guarded = [];

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $keyType = 'string';
}
