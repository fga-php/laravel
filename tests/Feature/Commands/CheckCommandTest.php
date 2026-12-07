<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;

final class CheckCommandTest extends CommandTestCase
{
    public function testItReportsAnAllowedPermission(): void
    {
        $alice = Fga\Subject\of('user', 'alice');
        $document = Fga\Resource\of('document', 'doc-1');

        FgaFacade::fake()->allow($alice, Fga\Action\of('can_read'), $document);

        $this
            ->artisan('fga:check', [
                'subject' => 'user:alice',
                'action' => 'can_read',
                'resource' => 'document:doc-1',
            ])
            ->expectsOutputToContain('✓')
            ->assertSuccessful();
    }

    public function testItReportsADeniedPermission(): void
    {
        FgaFacade::fake();

        $this
            ->artisan('fga:check', [
                'subject' => 'user:alice',
                'action' => 'can_read',
                'resource' => 'document:doc-1',
            ])
            ->expectsOutputToContain('✗')
            ->assertFailed();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:check', [
            'subject' => 'invalid',
            'action' => 'can_read',
            'resource' => 'document:doc-1',
        ])->assertFailed();
    }
}
