<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Fixtures;

final class DocumentPolicy
{
    public function can_read(User $user, Document $document): bool
    {
        return false;
    }

    public function can_write(User $user, Document $document): bool
    {
        return true;
    }
}
