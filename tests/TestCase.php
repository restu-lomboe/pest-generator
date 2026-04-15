<?php

namespace DeveloperAwam\PestGenerator\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use DeveloperAwam\PestGenerator\PestGeneratorServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            PestGeneratorServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('pest-generator.output_path', 'tests/Feature/Http');
        $app['config']->set('pest-generator.controller_namespace', 'App\\Http\\Controllers');
        $app['config']->set('pest-generator.controller_path', 'app/Http/Controllers');
        $app['config']->set('pest-generator.coverage_target', 80);
    }
}
