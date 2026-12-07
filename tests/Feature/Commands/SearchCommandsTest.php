<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature\Commands;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;

final class SearchCommandsTest extends CommandTestCase
{
    public function testItSearchesResources(): void
    {
        $alice = Fga\Subject\of('user', 'alice');

        FgaFacade::fake()->willReturnResources(
            $alice,
            Fga\Action\of('can_read'),
            Fga\Resource\type('document'),
            [Fga\Resource\of('document', 'doc-1'), Fga\Resource\of('document', 'doc-2')],
            Fga\Page\info('doc-2'),
        );

        $this
            ->artisan('fga:search-resources', [
                'subject' => 'user:alice',
                'action' => 'can_read',
                'type' => 'document',
                '--limit' => 2,
            ])
            ->expectsOutputToContain('doc-1')
            ->expectsOutputToContain('next_cursor: doc-2')
            ->assertSuccessful();
    }

    public function testItSearchesSubjects(): void
    {
        $document = Fga\Resource\of('document', 'doc-1');

        FgaFacade::fake()->willReturnSubjects(Fga\Subject\type('user'), Fga\Action\of('can_read'), $document, [
            Fga\Subject\of('user', 'alice'),
            Fga\Subject\of('user', 'bob'),
        ]);

        $this
            ->artisan('fga:search-subjects', [
                'resource' => 'document:doc-1',
                'action' => 'can_read',
                'subject-type' => 'user',
            ])
            ->expectsOutputToContain('alice')
            ->expectsOutputToContain('bob')
            ->assertSuccessful();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:search-resources', [
            'subject' => 'invalid',
            'action' => 'can_read',
            'type' => 'document',
        ])->assertFailed();
    }
}
