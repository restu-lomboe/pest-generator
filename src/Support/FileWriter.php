<?php

namespace DeveloperAwam\PestGenerator\Support;

use Illuminate\Filesystem\Filesystem;

class FileWriter
{
    public function __construct(protected Filesystem $files)
    {
    }

    /**
     * Write content to a file, creating any missing parent directories.
     *
     * @param  string  $relativePath  Path relative to base_path()
     * @param  string  $content       File content to write
     * @param  bool    $overwrite     When false, throws if the file already exists
     *
     * @throws \RuntimeException
     */
    public function write(string $relativePath, string $content, bool $overwrite = false): string
    {
        $absolutePath = base_path($relativePath);

        if ($this->files->exists($absolutePath) && ! $overwrite) {
            throw new \RuntimeException(
                "File [{$relativePath}] already exists. Use --force to overwrite."
            );
        }

        $directory = dirname($absolutePath);

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $this->files->put($absolutePath, $content);

        return $absolutePath;
    }

    /**
     * Determine whether a file already exists.
     */
    public function exists(string $relativePath): bool
    {
        return $this->files->exists(base_path($relativePath));
    }
}
