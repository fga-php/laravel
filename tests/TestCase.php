<?php

declare(strict_types=1);

namespace Fga\Laravel\Tests;

use Fga\Laravel\FgaManager;
use Fga\Laravel\FgaServiceProvider;
use Fga\Testing\FakeEvaluator;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Override;

abstract class TestCase extends OrchestraTestCase
{
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [FgaServiceProvider::class];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('fga.default', 'testing');
        $app['config']->set('fga.drivers.testing', ['driver' => 'testing']);
        $app['config']->set('fga.gates', ['can_read' => 'can_read']);
        $app['config']->set('fga.subject_type', 'user');

        $app->resolving(FgaManager::class, static function (FgaManager $manager): void {
            $manager->extend('testing', static fn(): FakeEvaluator => new FakeEvaluator());
        });
    }
}
