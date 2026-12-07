<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\DocumentPolicy;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;

final class PolicyTest extends TestCase
{
    public function testAPolicyAllowsAnFgaAction(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake()->allow($user->fgaSubject(), Fga\Action\of('can_read'), $document->fgaResource());

        self::assertTrue(new DocumentPolicy()->view($user, $document));
    }

    public function testAPolicyDeniesWhenFgaDenies(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        FgaFacade::fake();

        self::assertFalse(new DocumentPolicy()->view($user, $document));
    }
}
