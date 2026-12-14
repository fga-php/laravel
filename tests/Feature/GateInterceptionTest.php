<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\DocumentPolicy;
use Fga\Laravel\Tests\Fixtures\ThrowingEvaluator;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

final class GateInterceptionTest extends TestCase
{
    public function testItAllowsWhenNoGateOrPolicyIsDefined(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = FgaFacade::fake();
        $fake->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(Gate::forUser($user)->allows('can_read', $document));
        $fake->assertEvaluated($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());
    }

    public function testItDeniesWhenFgaDeniesAndNoGateOrPolicyIsDefined(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = FgaFacade::fake();

        self::assertFalse(Gate::forUser($user)->allows('can_read', $document));
        $fake->assertEvaluated($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());
    }

    public function testItAuthorizesThroughTheUserModel(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue($user->can('can_read', $document));
    }

    public function testAuthorizeThrowsWhenFgaDenies(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake();

        $this->expectException(AuthorizationException::class);

        Gate::forUser($user)->authorize('can_read', $document);
    }

    public function testItAcceptsResourceStringsAndObjects(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);
        $resource = $document->fgaResource();

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $resource);

        self::assertTrue(Gate::forUser($user)->allows('can_read', 'document:doc-1'));
        self::assertTrue(Gate::forUser($user)->allows('can_read', $resource));
    }

    public function testExplicitGatesTakePrecedenceOverFga(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = FgaFacade::fake();
        $fake->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        Gate::define('can_read', static fn(): bool => false);

        self::assertFalse(Gate::forUser($user)->allows('can_read', $document));
        $fake->assertEvaluationCount(0);

        Gate::define('publish', static fn(): bool => true);

        self::assertTrue(Gate::forUser($user)->allows('publish', $document));
        $fake->assertEvaluationCount(0);
    }

    public function testPolicyMethodsTakePrecedenceOverFga(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);

        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $fake = FgaFacade::fake();
        $fake->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertFalse(Gate::forUser($user)->allows('can_read', $document));
        self::assertTrue(Gate::forUser($user)->allows('can_write', $document));
        $fake->assertEvaluationCount(0);
    }

    public function testFgaAnswersAbilitiesMissingFromThePolicy(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);

        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_delete'), $document->fgaResource());

        self::assertTrue(Gate::forUser($user)->allows('can_delete', $document));
    }

    public function testGuestsAreEvaluatedAsTheWildcardSubject(): void
    {
        $document = new Document(['id' => 'doc-1']);
        $wildcard = Fga\Subject\wildcard('user');

        $fake = FgaFacade::fake();
        $fake->allow($wildcard, Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(Gate::forUser(null)->allows('can_read', $document));
        $fake->assertEvaluated($wildcard, Fga\Action\of('can_read'), $document->fgaResource());
    }

    public function testGuestsAreDeniedWithoutAWildcardGrant(): void
    {
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake();

        self::assertFalse(Gate::forUser(null)->allows('can_read', $document));
    }

    public function testGuestWildcardUsesTheConfiguredSubjectType(): void
    {
        $this->app['config']->set('fga.subject_type', 'visitor');

        $document = new Document(['id' => 'doc-1']);
        $wildcard = Fga\Subject\wildcard('visitor');

        FgaFacade::fake()->allow($wildcard, Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(Gate::forUser(null)->allows('can_read', $document));
    }

    public function testNonFgaArgumentsAreDeferred(): void
    {
        $user = new User(['id' => 'alice']);
        $gate = Gate::forUser($user);

        FgaFacade::fake()->allowAll();

        self::assertFalse($gate->allows('can_read'));
        self::assertFalse($gate->allows('can_read', 'not-a-resource'));
        self::assertFalse($gate->allows('can_read', Document::class));
        self::assertFalse($gate->allows('can_read', 123));
        self::assertFalse($gate->allows('can_read', [['nested']]));
        self::assertFalse($gate->allows('can_read', null));
        self::assertFalse($gate->allows('can_read', new Document()));
    }

    public function testFgaDenialDefersToLaterBeforeHooks(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake();
        Gate::before(static fn(): bool => true);

        self::assertTrue(Gate::forUser($user)->allows('can_read', $document));
    }

    public function testBackendExceptionsPropagate(): void
    {
        $this->app['config']->set('fga.default', 'throwing');
        $this->app['config']->set('fga.drivers.throwing', ['driver' => 'throwing']);
        FgaFacade::extend('throwing', static fn(): ThrowingEvaluator => new ThrowingEvaluator());

        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        $this->expectException(RuntimeException::class);

        Gate::forUser($user)->allows('can_read', $document);
    }
}
