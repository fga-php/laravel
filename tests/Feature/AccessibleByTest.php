<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga\Access\AccessSet;
use Fga\Laravel\Facades\Fga;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\User;
use Fga\Laravel\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

final class AccessibleByTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('documents', static function (Blueprint $table): void {
            $table->string('id')->primary();
        });
    }

    public function testItBuildsAnAccessFilteredQuery(): void
    {
        $user = new User(['id' => 'alice']);

        Fga::fake()->willReturnAccessSet(
            $user->fgaObject(),
            'can_read',
            'document',
            new AccessSet("SELECT 'a' AS object_id"),
        );

        $query = Document::query()->accessibleBy($user, 'can_read');

        self::assertStringContainsString("documents.id::text IN (SELECT 'a' AS object_id)", $query->toSql());
        self::assertSame([], $query->getBindings());
    }

    public function testItCarriesTheAccessSetBindings(): void
    {
        $user = new User(['id' => 'alice']);

        Fga::fake()->willReturnAccessSet(
            $user->fgaObject(),
            'can_read',
            'document',
            new AccessSet('SELECT object_id FROM accessible_documents(?, ?)', ['user', 'alice']),
        );

        $query = Document::query()->accessibleBy($user, 'can_read');

        self::assertSame(['user', 'alice'], $query->getBindings());
    }
}
