<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature\Commands;

use Fga\Laravel\Facades\Fga;
use Fga\ObjectRef;

final class ListCommandsTest extends CommandTestCase
{
    public function testItListsObjects(): void
    {
        $alice = ObjectRef\of('user', 'alice');

        Fga::fake()->willReturnObjects($alice, 'can_read', 'document', ['doc-1', 'doc-2'], 'doc-2');

        $this
            ->artisan('fga:list-objects', [
                'subject' => 'user:alice',
                'relation' => 'can_read',
                'type' => 'document',
                '--limit' => 2,
            ])
            ->expectsOutputToContain('doc-1')
            ->expectsOutputToContain('next_cursor: doc-2')
            ->assertSuccessful();
    }

    public function testItListsSubjects(): void
    {
        $document = ObjectRef\of('document', 'doc-1');

        Fga::fake()->willReturnSubjects($document, 'can_read', 'user', ['alice', 'bob']);

        $this
            ->artisan('fga:list-subjects', [
                'object' => 'document:doc-1',
                'relation' => 'can_read',
                'subject-type' => 'user',
            ])
            ->expectsOutputToContain('alice')
            ->expectsOutputToContain('bob')
            ->assertSuccessful();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:list-objects', [
            'subject' => 'invalid',
            'relation' => 'can_read',
            'type' => 'document',
        ])->assertFailed();
    }
}
