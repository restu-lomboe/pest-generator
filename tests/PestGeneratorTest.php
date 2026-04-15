<?php

use DeveloperAwam\PestGenerator\Analyzers\RouteAnalyzer;
use DeveloperAwam\PestGenerator\Support\ControllerFinder;
use DeveloperAwam\PestGenerator\Support\FileWriter;

describe('PestGeneratorServiceProvider', function () {

    test('service provider is registered', function () {
        expect(app()->providerIsLoaded(\DeveloperAwam\PestGenerator\PestGeneratorServiceProvider::class))
            ->toBeTrue();
    });

    test('config file is loaded with correct defaults', function () {
        expect(config('pest-generator'))->toBeArray();
        expect(config('pest-generator.coverage_target'))->toBe(80);
        expect(config('pest-generator.output_path'))->toBe('tests/Feature/Http');
        expect(config('pest-generator.overwrite'))->toBeFalse();
    });

    test('artisan command pest:generate is registered', function () {
        expect(Artisan::all())->toHaveKey('pest:generate');
    });

    test('artisan command pest:generate-all is registered', function () {
        expect(Artisan::all())->toHaveKey('pest:generate-all');
    });

});

describe('ControllerFinder', function () {

    test('can be resolved from the service container', function () {
        expect(app(ControllerFinder::class))->toBeInstanceOf(ControllerFinder::class);
    });

    test('throws InvalidArgumentException for an unknown controller', function () {
        expect(fn () => app(ControllerFinder::class)->resolve('GhostController'))
            ->toThrow(\InvalidArgumentException::class);
    });

});

describe('RouteAnalyzer', function () {

    test('can be resolved from the service container', function () {
        expect(app(RouteAnalyzer::class))->toBeInstanceOf(RouteAnalyzer::class);
    });

    test('resolves a URI with a single route parameter', function () {
        $result = app(RouteAnalyzer::class)->resolveUri('/posts/{id}', ['id' => 5]);

        expect($result)->toBe('/posts/5');
    });

    test('resolves a URI with multiple route parameters', function () {
        $result = app(RouteAnalyzer::class)->resolveUri('/posts/{post}/comments/{comment}', [
            'post'    => 1,
            'comment' => 2,
        ]);

        expect($result)->toBe('/posts/1/comments/2');
    });

    test('leaves unmatched parameters untouched', function () {
        $result = app(RouteAnalyzer::class)->resolveUri('/posts/{id}', []);

        // No value provided, the placeholder stays but the default (1) is used
        expect($result)->toBe('/posts/1');
    });

});

describe('FileWriter', function () {

    test('writes a file and creates missing directories', function () {
        $writer = app(FileWriter::class);
        $path   = 'tests/.tmp_pest_gen/SampleTest.php';

        @unlink(base_path($path));

        $writer->write($path, '<?php // sample');

        expect(file_exists(base_path($path)))->toBeTrue();

        // Cleanup
        unlink(base_path($path));
        @rmdir(base_path('tests/.tmp_pest_gen'));
    });

    test('throws RuntimeException when file exists and overwrite is false', function () {
        $writer = app(FileWriter::class);
        $path   = 'tests/.tmp_pest_gen/ExistsTest.php';

        @mkdir(dirname(base_path($path)), 0755, true);
        file_put_contents(base_path($path), '<?php');

        expect(fn () => $writer->write($path, '<?php // new', false))
            ->toThrow(\RuntimeException::class);

        // Cleanup
        unlink(base_path($path));
        @rmdir(base_path('tests/.tmp_pest_gen'));
    });

    test('overwrites an existing file when overwrite is true', function () {
        $writer = app(FileWriter::class);
        $path   = 'tests/.tmp_pest_gen/OverwriteTest.php';

        @mkdir(dirname(base_path($path)), 0755, true);
        file_put_contents(base_path($path), '<?php // old');

        $writer->write($path, '<?php // new', true);

        expect(file_get_contents(base_path($path)))->toContain('// new');

        // Cleanup
        unlink(base_path($path));
        @rmdir(base_path('tests/.tmp_pest_gen'));
    });

});
