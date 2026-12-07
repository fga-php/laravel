<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Gate;

final class FakeTest extends TestCase
{
    public function testItEvaluatesModelsThroughTheFakeEvaluator(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = FgaFacade::fake();
        $fake->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(FgaFacade::allows($user, 'can_read', $document));
        $fake->assertEvaluated($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());
    }

    public function testItAcceptsEntityObjects(): void
    {
        $alice = Fga\Subject\of('user', 'alice');
        $document = Fga\Resource\of('document', 'doc-1');

        FgaFacade::fake()->allow($alice, Fga\Action\of('can_read'), $document);

        self::assertTrue(FgaFacade::allows($alice, 'can_read', $document));
    }

    public function testTheRegisteredGateUsesTheFakeEvaluator(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(Gate::forUser($user)->allows('can_read', $document));
    }

    public function testAGateWithoutAModelIsDenied(): void
    {
        self::assertFalse(Gate::forUser(new User(['id' => 'alice']))->allows('can_read'));
    }
}
