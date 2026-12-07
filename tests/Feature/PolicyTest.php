<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga\Laravel\Facades\Fga;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\DocumentPolicy;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;

final class PolicyTest extends TestCase
{
    public function testAPolicyAllowsAnFgaRelation(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        Fga::fake()->allow($user->fgaObject(), 'can_read', $document->fgaObject());

        self::assertTrue(new DocumentPolicy()->view($user, $document));
    }

    public function testAPolicyDeniesWhenFgaDenies(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        Fga::fake();

        self::assertFalse(new DocumentPolicy()->view($user, $document));
    }
}
