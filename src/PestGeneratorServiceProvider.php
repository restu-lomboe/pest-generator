<?php

namespace DeveloperAwam\PestGenerator;

use Illuminate\Support\ServiceProvider;
use DeveloperAwam\PestGenerator\Commands\GeneratePestTestCommand;
use DeveloperAwam\PestGenerator\Commands\GeneratePestTestAllCommand;

class PestGeneratorServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/pest-generator.php',
            'pest-generator'
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/pest-generator.php' => config_path('pest-generator.php'),
        ], 'pest-generator-config');

        // Publish stubs (optional, so users can customize)
        $this->publishes([
            __DIR__ . '/Stubs' => base_path('stubs/pest-generator'),
        ], 'pest-generator-stubs');

        // Register artisan commands (only in CLI context)
        if ($this->app->runningInConsole()) {
            $this->commands([
                GeneratePestTestCommand::class,
                GeneratePestTestAllCommand::class,
            ]);
        }
    }
}
