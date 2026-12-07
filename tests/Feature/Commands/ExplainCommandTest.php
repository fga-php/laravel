<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature\Commands;

use Fga\Laravel\Facades\Fga;
use Fga\ObjectRef;
use Fga\Trace\Trace;
use Fga\Trace\TraceNode;

final class ExplainCommandTest extends CommandTestCase
{
    public function testItRendersATrace(): void
    {
        $alice = ObjectRef\of('user', 'alice');
        $document = ObjectRef\of('document', 'doc-1');

        Fga::fake()->willExplain(
            $alice,
            'can_read',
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
                'relation' => 'can_read',
                'object' => 'document:doc-1',
            ])
            ->expectsOutputToContain('direct grant')
            ->assertSuccessful();
    }

    public function testItPrintsJson(): void
    {
        $alice = ObjectRef\of('user', 'alice');
        $document = ObjectRef\of('document', 'doc-1');

        Fga::fake()->willExplain(
            $alice,
            'can_read',
            $document,
            new Trace('document:doc-1', 'can_read', 'user:alice', true),
        );

        $this
            ->artisan('fga:explain', [
                'subject' => 'user:alice',
                'relation' => 'can_read',
                'object' => 'document:doc-1',
                '--json' => true,
            ])
            ->expectsOutputToContain('"object": "document:doc-1"')
            ->assertSuccessful();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:explain', [
            'subject' => 'invalid',
            'relation' => 'can_read',
            'object' => 'document:doc-1',
        ])->assertFailed();
    }
}
