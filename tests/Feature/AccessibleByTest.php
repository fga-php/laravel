<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga;
use Fga\Access\AccessSet;
use Fga\Exception\UnsupportedOperation;
use Fga\Laravel\Facades\Fga as FgaFacade;
use Fga\Laravel\Tests\Fixtures\Document;
use Fga\Laravel\Tests\Fixtures\EvaluatorOnly;
use Fga\Laravel\Tests\Fixtures\SearchOnlyEvaluator;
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

        FgaFacade::fake()->willReturnAccessSet(
            $user->fgaSubject(),
            Fga\Action\of('can_read'),
            Fga\Resource\type('document'),
            new AccessSet("SELECT 'a' AS object_id"),
        );

        $query = Document::query()->accessibleBy($user, 'can_read');

        self::assertStringContainsString("documents.id::text IN (SELECT 'a' AS object_id)", $query->toSql());
        self::assertSame([], $query->getBindings());
    }

    public function testItCarriesTheAccessSetBindings(): void
    {
        $user = new User(['id' => 'alice']);

        FgaFacade::fake()->willReturnAccessSet(
            $user->fgaSubject(),
            Fga\Action\of('can_read'),
            Fga\Resource\type('document'),
            new AccessSet('SELECT object_id FROM accessible_documents(?, ?)', ['user', 'alice']),
        );

        $query = Document::query()->accessibleBy($user, 'can_read');

        self::assertSame(['user', 'alice'], $query->getBindings());
    }

    public function testItFallsBackToResourceSearch(): void
    {
        $user = new User(['id' => 'alice']);
        $evaluator = new SearchOnlyEvaluator(Fga\Search\resource_result([
            Fga\Resource\of('document', 'doc-1'),
            Fga\Resource\of('document', 'doc-2'),
        ]));

        FgaFacade::extend('search-only', static fn(): SearchOnlyEvaluator => $evaluator);
        $this->app['config']->set('fga.default', 'search-only');
        $this->app['config']->set('fga.drivers.search-only', ['driver' => 'search-only']);

        $query = Document::query()->accessibleBy($user, 'can_read');

        self::assertStringContainsString('"documents"."id" in (?, ?)', $query->toSql());
        self::assertSame(['doc-1', 'doc-2'], $query->getBindings());
    }

    public function testItRejectsEvaluatorsWithoutAccessSupport(): void
    {
        $user = new User(['id' => 'alice']);

        FgaFacade::extend('evaluation-only', static fn(): EvaluatorOnly => new EvaluatorOnly());
        $this->app['config']->set('fga.default', 'evaluation-only');
        $this->app['config']->set('fga.drivers.evaluation-only', ['driver' => 'evaluation-only']);

        $this->expectException(UnsupportedOperation::class);

        Document::query()->accessibleBy($user, 'can_read');
    }
}
