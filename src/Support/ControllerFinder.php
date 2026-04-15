<?php

namespace DeveloperAwam\PestGenerator\Support;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class ControllerFinder
{
    /**
     * Discover all controller classes in the configured directory.
     *
     * @return string[] Fully-qualified class names
     */
    public function findAll(?string $directory = null, ?string $namespace = null): array
    {
        $directory = $directory ?? config('pest-generator.controller_path', 'app/Http/Controllers');
        $namespace = $namespace ?? config('pest-generator.controller_namespace', 'App\\Http\\Controllers');

        $fullPath = base_path($directory);

        if (! is_dir($fullPath)) {
            return [];
        }

        $finder  = new Finder();
        $classes = [];

        $finder->files()->in($fullPath)->name('*.php');

        foreach ($finder as $file) {
            $className = $namespace . '\\' . str_replace(
                ['/', '.php'],
                ['\\', ''],
                $file->getRelativePathname()
            );

            if (! class_exists($className)) {
                continue;
            }

            $reflection = new \ReflectionClass($className);

            if ($reflection->isAbstract() || $reflection->isInterface()) {
                continue;
            }

            if (! is_subclass_of($className, \Illuminate\Routing\Controller::class)) {
                continue;
            }

            $classes[] = $className;
        }

        return $classes;
    }

    /**
     * Resolve a short controller name or FQCN to a fully-qualified class name.
     *
     * @example 'PostController'       => 'App\Http\Controllers\PostController'
     * @example 'Api/UserController'   => 'App\Http\Controllers\Api\UserController'
     */
    public function resolve(string $name): string
    {
        if (class_exists($name)) {
            return $name;
        }

        $namespace = config('pest-generator.controller_namespace', 'App\\Http\\Controllers');

        $name = str_replace('/', '\\', $name);

        $candidates = [
            $namespace . '\\' . $name,
            $name,
        ];

        foreach ($candidates as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        throw new \InvalidArgumentException(
            "Controller [{$name}] not found. " .
            'Make sure the class name is correct and has been autoloaded.'
        );
    }
}
