<?php

namespace DeveloperAwam\PestGenerator\Commands;

use Illuminate\Console\Command;
use DeveloperAwam\PestGenerator\Generators\PestTestGenerator;
use DeveloperAwam\PestGenerator\Support\ControllerFinder;
use DeveloperAwam\PestGenerator\Support\FileWriter;

class GeneratePestTestAllCommand extends Command
{
    /**
     * Usage examples:
     *   php artisan pest:generate-all
     *   php artisan pest:generate-all --force
     *   php artisan pest:generate-all --path=app/Http/Controllers/Api
     */
    protected $signature = 'pest:generate-all
        {--force      : Overwrite all existing test files}
        {--dry-run    : Preview output without writing to disk}
        {--path=      : Scan a specific controller directory (relative to project root)}
        {--namespace= : Namespace matching the --path option}';

    protected $description = 'Auto-generate Pest test files for every controller in the project.';

    public function __construct(
        protected PestTestGenerator $generator,
        protected ControllerFinder $finder,
        protected FileWriter $writer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $force     = $this->option('force');
        $dryRun    = $this->option('dry-run');
        $path      = $this->option('path');
        $namespace = $this->option('namespace');

        $this->info('');
        $this->info('  <fg=cyan>🧪 DeveloperAwam — Pest Test Generator (All Controllers)</>');
        $this->info('  ' . str_repeat('─', 55));

        if ($force) {
            config(['pest-generator.overwrite' => true]);
        }

        $controllers = $this->finder->findAll($path, $namespace);

        if (empty($controllers)) {
            $this->warn('  ⚠  No controllers found.');
            $this->line('  Check the controller_path setting in config/pest-generator.php.');

            return self::SUCCESS;
        }

        $this->line('  Found <fg=yellow>' . count($controllers) . '</> controller(s).');
        $this->line('');

        $generated = 0;
        $skipped   = 0;
        $failed    = 0;
        $results   = [];

        $bar = $this->output->createProgressBar(count($controllers));
        $bar->setFormat('  %current%/%max% [%bar%] %percent:3s%% — %message%');
        $bar->start();

        foreach ($controllers as $controllerClass) {
            $shortName = class_basename($controllerClass);
            $bar->setMessage($shortName);

            try {
                $result = $this->generator->generateWithContext($controllerClass);

                if ($result['skipped']) {
                    $skipped++;
                    $results[] = ['status' => 'skip', 'class' => $shortName, 'path' => $result['path'], 'error' => ''];
                } elseif ($dryRun) {
                    $generated++;
                    $results[] = ['status' => 'dry', 'class' => $shortName, 'path' => $result['path'], 'error' => ''];
                } else {
                    $this->writer->write($result['path'], $result['content'], $force);
                    $generated++;
                    $results[] = ['status' => 'ok', 'class' => $shortName, 'path' => $result['path'], 'error' => ''];
                }
            } catch (\Throwable $e) {
                $failed++;
                $results[] = ['status' => 'fail', 'class' => $shortName, 'path' => '', 'error' => $e->getMessage()];
            }

            $bar->advance();
        }

        $bar->finish();
        $this->line('');
        $this->line('');

        // Results table
        $this->table(
            ['Controller', 'Status', 'Path / Error'],
            array_map(fn (array $r) => [
                $r['class'],
                match ($r['status']) {
                    'ok'   => '<fg=green>✓ Generated</>',
                    'dry'  => '<fg=cyan>~ Dry Run</>',
                    'skip' => '<fg=yellow>⚠ Skipped</>',
                    'fail' => '<fg=red>✗ Failed</>',
                    default => '-',
                },
                $r['path'] ?: $r['error'],
            ], $results)
        );

        $this->line('');
        $this->line("  ✓ Generated : <fg=green>{$generated}</>");
        $this->line("  ⚠ Skipped   : <fg=yellow>{$skipped}</>");
        $this->line("  ✗ Failed    : <fg=red>{$failed}</>");
        $this->line('');

        if (! $dryRun && $generated > 0) {
            $this->line('  <fg=gray>Run all tests:</> ./vendor/bin/pest');
            $this->line('  <fg=gray>With coverage:</> ./vendor/bin/pest --coverage --min=' . config('pest-generator.coverage_target', 80));
        }

        $this->line('');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
