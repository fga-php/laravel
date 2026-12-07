<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Trace\Trace;
use Fga\Trace\TraceNode;

final class ExplainCommandTest extends CommandTestCase
{
    public function testItRendersATrace(): void
    {
        $alice = Fga\Subject\of('user', 'alice');
        $document = Fga\Resource\of('document', 'doc-1');

        FgaFacade::fake()->willExplain(
            $alice,
            Fga\Action\of('can_read'),
            $document,
            new Trace(
                'document:doc-1',
                'can_read',
                'user:alice',
                true,
                new TraceNode('direct', 'direct grant', [], [], [], true),
                false,
                1,
            ),
        );

        $this
            ->artisan('fga:explain', [
                'subject' => 'user:alice',
                'action' => 'can_read',
                'resource' => 'document:doc-1',
            ])
            ->expectsOutputToContain('direct grant')
            ->assertSuccessful();
    }

    public function testItPrintsJson(): void
    {
        $alice = Fga\Subject\of('user', 'alice');
        $document = Fga\Resource\of('document', 'doc-1');

        FgaFacade::fake()->willExplain(
            $alice,
            Fga\Action\of('can_read'),
            $document,
            new Trace('document:doc-1', 'can_read', 'user:alice', true),
        );

        $this
            ->artisan('fga:explain', [
                'subject' => 'user:alice',
                'action' => 'can_read',
                'resource' => 'document:doc-1',
                '--json' => true,
            ])
            ->expectsOutputToContain('"object": "document:doc-1"')
            ->assertSuccessful();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:explain', [
            'subject' => 'invalid',
            'action' => 'can_read',
            'resource' => 'document:doc-1',
        ])->assertFailed();
    }
}
