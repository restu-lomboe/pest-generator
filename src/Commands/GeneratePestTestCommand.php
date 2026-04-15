<?php

namespace DeveloperAwam\PestGenerator\Commands;

use Illuminate\Console\Command;
use DeveloperAwam\PestGenerator\Generators\PestTestGenerator;
use DeveloperAwam\PestGenerator\Support\ControllerFinder;
use DeveloperAwam\PestGenerator\Support\FileWriter;

class GeneratePestTestCommand extends Command
{
    /**
     * Usage examples:
     *   php artisan pest:generate PostController
     *   php artisan pest:generate Api/UserController --force
     *   php artisan pest:generate PostController --dry-run
     */
    protected $signature = 'pest:generate
        {controller : Controller name (e.g. PostController or Api/UserController)}
        {--force    : Overwrite an existing test file}
        {--dry-run  : Preview the generated output without writing to disk}';

    protected $description = 'Auto-generate a Pest test file from a controller\'s public methods.';

    public function __construct(
        protected PestTestGenerator $generator,
        protected ControllerFinder $finder,
        protected FileWriter $writer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $controllerInput = $this->argument('controller');
        $force           = $this->option('force');
        $dryRun          = $this->option('dry-run');

        $this->info('');
        $this->info('  <fg=cyan>🧪 DeveloperAwam — Pest Test Generator</>');
        $this->info('  ' . str_repeat('─', 40));

        // Resolve the controller class
        try {
            $controllerClass = $this->finder->resolve($controllerInput);
        } catch (\InvalidArgumentException $e) {
            $this->error("  ✗ {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->line("  Controller : <fg=yellow>{$controllerClass}</>");

        if ($force) {
            config(['pest-generator.overwrite' => true]);
        }

        // Generate
        try {
            $result = $this->generator->generateWithContext($controllerClass);
        } catch (\Throwable $e) {
            $this->error("  ✗ Generation failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        // Dry-run: show preview only
        if ($dryRun) {
            $this->line('');
            $this->line('  <fg=yellow>DRY RUN — no file written</>');
            $this->line("  Output path : <fg=cyan>{$result['path']}</>");
            $this->line('');
            $this->line('  Preview:');
            $this->line('  ' . str_repeat('─', 60));
            $this->line($result['content']);

            return self::SUCCESS;
        }

        // Skipped
        if ($result['skipped']) {
            $this->warn("  ⚠  Skipped: {$result['reason']}");
            $this->line("  Path: {$result['path']}");

            return self::SUCCESS;
        }

        // Write file
        try {
            $this->writer->write($result['path'], $result['content'], $force);
        } catch (\RuntimeException $e) {
            $this->error("  ✗ {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info('  ✓ Test file generated successfully!');
        $this->line("  Path: <fg=green>{$result['path']}</>");
        $this->line('');
        $this->line('  <fg=gray>Run tests:</> ./vendor/bin/pest');
        $this->line('  <fg=gray>With coverage:</> ./vendor/bin/pest --coverage --min=' . config('pest-generator.coverage_target', 80));
        $this->line('');

        return self::SUCCESS;
    }
}
