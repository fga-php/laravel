<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests\Feature;

use Fga\AccessFilter;
use Fga\ActionSearcher;
use Fga\Evaluator;
use Fga\Exception\UnsupportedOperation;
use Fga\Expander;
use Fga\Explainer;
use Fga\Laravel\Exceptions\ConfigurationException;
use Fga\Laravel\Facades\Fga;
use Fga\Laravel\FgaManager;
use Fga\Laravel\FgaServiceProvider;
use Fga\Laravel\Tests\Fixtures\EvaluatorOnly;
use Fga\Laravel\Tests\TestCase;
use Fga\ResourceSearcher;
use Fga\SubjectSearcher;
use Fga\Testing\FakeEvaluator;
use Illuminate\Support\Facades\Gate;

final class ServiceProviderTest extends TestCase
{
    public function testItBindsTheManagerAndDefaultEvaluator(): void
    {
        self::assertInstanceOf(FgaManager::class, $this->app->make(FgaManager::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(Evaluator::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make('fga'));
    }

    public function testItBindsEveryCapability(): void
    {
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(SubjectSearcher::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(ResourceSearcher::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(ActionSearcher::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(Explainer::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(Expander::class));
        self::assertInstanceOf(FakeEvaluator::class, $this->app->make(AccessFilter::class));
    }

    public function testItUsesTheConfiguredDefaultDriver(): void
    {
        self::assertSame('testing', Fga::getDefaultDriver());
        self::assertInstanceOf(FakeEvaluator::class, Fga::driver());
    }

    public function testItFallsBackWhenTheDefaultDriverIsEmpty(): void
    {
        $this->app['config']->set('fga.default', '');

        self::assertSame('melange', Fga::getDefaultDriver());
    }

    public function testItResolvesADriverThroughItsDriverName(): void
    {
        $this->app['config']->set('fga.drivers.alias', ['driver' => 'testing']);

        self::assertInstanceOf(FakeEvaluator::class, Fga::driver('alias'));
    }

    public function testItRegistersCustomDrivers(): void
    {
        Fga::extend('custom', static fn(): FakeEvaluator => new FakeEvaluator());
        $this->app['config']->set('fga.drivers.custom', ['driver' => 'custom']);

        self::assertInstanceOf(FakeEvaluator::class, Fga::driver('custom'));
    }

    public function testItRejectsAnUnknownDriver(): void
    {
        $this->expectException(ConfigurationException::class);

        Fga::driver('missing');
    }

    public function testItReplacesTheDefaultDriverWithTheFake(): void
    {
        $fake = Fga::fake();

        self::assertSame($fake, Fga::driver());
        self::assertSame($fake, $this->app->make(Evaluator::class));
        self::assertSame($fake, $this->app->make(AccessFilter::class));
    }

    public function testItRejectsCapabilitiesForEvaluatorsThatDoNotImplementThem(): void
    {
        $this->app->instance(Evaluator::class, new EvaluatorOnly());

        $this->expectException(UnsupportedOperation::class);

        $this->app->make(AccessFilter::class);
    }

    public function testItRegistersConfiguredGates(): void
    {
        self::assertTrue(Gate::has('can_read'));
    }

    public function testItPublishesTheConfiguration(): void
    {
        $paths = FgaServiceProvider::pathsToPublish(FgaServiceProvider::class, 'fga-config');

        self::assertNotEmpty($paths);
    }
}
