<?php

namespace Stepanenko3\NovaCards\Tests;

use Laravel\Nova\Nova;
use Orchestra\Testbench\TestCase as Orchestra;
use Stepanenko3\LaravelSystemResources\SystemResourcesServiceProvider;
use Stepanenko3\NovaCards\NovaCardsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Nova::flush();
    }

    protected function getPackageProviders($app): array
    {
        return [SystemResourcesServiceProvider::class, NovaCardsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // Laravel Nova is not installed in tests: tests/Fixtures/nova-stub stands in
        // for the few Nova classes this package uses. Its "nova" middleware group is empty.
        $app['router']->middlewareGroup('nova', []);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('database.default', 'testing');
    }
}
