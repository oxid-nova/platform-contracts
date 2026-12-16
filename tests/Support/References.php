<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Support;

use stdClass;

/**
 * Finds the "$ref" values of a contract file and checks that each one names a file of the package
 * and a location in that file.
 */
final class References
{
    /**
     * @return list<string> each "$ref" value of the document
     */
    public static function of(mixed $node): array
    {
        if (!is_array($node) && !$node instanceof stdClass) {
            return [];
        }
        $found = [];
        foreach ((array) $node as $key => $value) {
            $found[] = $key === '$ref' && is_string($value) ? [$value] : self::of($value);
        }

        return array_merge(...$found);
    }

    /**
     * @param string $file the contract file that holds the reference, relative to the package
     */
    public static function resolves(string $file, string $reference): bool
    {
        [$path, $pointer] = array_pad(explode('#', $reference, 2), 2, '');
        $target = $path === '' ? $file : self::normalise(dirname($file) . '/' . $path);
        if ($target === null || !is_file(Contracts::root() . '/' . $target)) {
            return false;
        }

        return self::pointerExists(Contracts::document($target), $pointer);
    }

    private static function normalise(string $path): ?string
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..' && array_pop($segments) === null) {
                return null;
            }
            if ($segment !== '..' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    private static function pointerExists(mixed $node, string $pointer): bool
    {
        if ($pointer === '') {
            return true;
        }
        foreach (explode('/', substr($pointer, 1)) as $token) {
            $token = str_replace(['~1', '~0'], ['/', '~'], $token);
            $children = is_array($node) || $node instanceof stdClass ? (array) $node : [];
            if (!array_key_exists($token, $children)) {
                return false;
            }
            $node = $children[$token];
        }

        return true;
    }
}
