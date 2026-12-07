<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga\Laravel\Facades\Fga;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;
use Fga\ObjectRef;
use Illuminate\Support\Facades\Gate;

final class FakeTest extends TestCase
{
    public function testItChecksModelsThroughTheFakeChecker(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = Fga::fake();
        $fake->allow($user->fgaObject(), 'can_read', $document->fgaObject());

        self::assertTrue(Fga::check($user, 'can_read', $document));
        $fake->assertChecked($user->fgaObject(), 'can_read', $document->fgaObject());
    }

    public function testItAcceptsObjectReferences(): void
    {
        $alice = ObjectRef\of('user', 'alice');
        $document = ObjectRef\of('document', 'doc-1');

        Fga::fake()->allow($alice, 'can_read', $document);

        self::assertTrue(Fga::check($alice, 'can_read', $document));
    }

    public function testTheRegisteredGateUsesTheFakeChecker(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        Fga::fake()->allow($user->fgaObject(), 'can_read', $document->fgaObject());

        self::assertTrue(Gate::forUser($user)->allows('can_read', $document));
    }

    public function testAGateWithoutAModelIsDenied(): void
    {
        self::assertFalse(Gate::forUser(new User(['id' => 'alice']))->allows('can_read'));
    }
}
