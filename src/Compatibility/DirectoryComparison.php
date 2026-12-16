<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Compares the schema files of the last release with the files of the same path in the working copy.
 * A new file is compatible: a breaking change is a new version file.
 */
final readonly class DirectoryComparison
{
    private function __construct(private SchemaComparison $schemas)
    {
    }

    public static function ofSchemas(): self
    {
        return new self(SchemaComparison::withAllRules());
    }

    /**
     * @param string $released directory with the schema files of the last release
     * @param string $current directory with the schema files that replace them
     * @return list<Violation>
     */
    public function compare(string $released, string $current): array
    {
        $found = [];
        foreach (self::schemaFiles($released) as $path) {
            $found = [...$found, ...$this->compareFile($released . '/' . $path, $current . '/' . $path, $path)];
        }

        return $found;
    }

    /**
     * @return list<Violation>
     */
    private function compareFile(string $released, string $current, string $path): array
    {
        if (!is_file($current)) {
            return [new Violation($path, 'file-removed', 'The released file is missing.')];
        }

        return $this->schemas->compare(self::decode($released), self::decode($current), $path . '#');
    }

    private static function decode(string $file): mixed
    {
        return json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<string> the JSON files below the directory, relative to it, in a stable order
     */
    private static function schemaFiles(string $directory): array
    {
        $paths = [];
        $tree = new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS);
        $files = new RecursiveIteratorIterator($tree);
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && $file->getExtension() === 'json') {
                $paths[] = substr($file->getPathname(), strlen($directory) + 1);
            }
        }
        sort($paths);

        return $paths;
    }
}
