<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Gate;
use Override;

final class GateInterceptionDisabledTest extends TestCase
{
    #[Override]
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('fga.gate_interception', false);
    }

    public function testGateInterceptionCanBeDisabled(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertFalse(Gate::forUser($user)->allows('can_read', $document));
    }
}
