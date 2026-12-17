<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\FileSystem;

use Medas\Core\Attributes\Service;

/**
 * Turns a path into an absolute one, only by looking at its text. So it also works for files that don't exist, and for
 * paths of another operating system.
 *
 * @notFor Checking whether a path is safe. It doesn't notice links; use `PathValidator` for that.
 * @see PathValidator
 */
#[Service]
readonly class PathNormalizer
{
    private const string SLASH = '/';
    private const string BACKSLASH = '\\';
    private const string DOUBLE_BACKSLASH = '\\\\';

    /**
     * Returns the absolute path, without `.` and `..` in it and without double separators.
     *
     * A path that starts with a slash keeps slashes, and one that starts with two backslashes keeps those. Other paths
     * get `$directorySeparator`.
     *
     * @param string|null $workingDirectory What a relative path is relative to. By default, that's the current one.
     */
    public function normalize(
        string      $path,
        string      $directorySeparator = DIRECTORY_SEPARATOR,
        string|null $workingDirectory = null,
    ): string
    {
        $workingDirectory ??= getcwd();

        if (str_starts_with($path, '.')) {
            $path = $workingDirectory . $directorySeparator . $path;
        }

        if ($this->isRelative($path)) {
            $path = $workingDirectory . $directorySeparator . $path;
        }

        $startsWithDoubleBackslash = str_starts_with($path, self::DOUBLE_BACKSLASH);
        $path = str_replace(self::BACKSLASH, self::SLASH, $path);
        $startsWithSlash = (!$startsWithDoubleBackslash) && str_starts_with($path, self::SLASH);
        $parts = array_filter(explode(self::SLASH, $path), fn($part) => strlen($part));
        $absolutes = [];

        foreach ($parts as $part) {
            if ('.' === $part) {
                continue;
            }

            if ('..' === $part) {
                array_pop($absolutes);
            }
            else {
                $absolutes[] = $part;
            }
        }

        if ($startsWithDoubleBackslash) {
            $path = self::DOUBLE_BACKSLASH . implode(self::BACKSLASH, $absolutes);
        }
        elseif ($startsWithSlash) {
            $path = self::SLASH . implode(self::SLASH, $absolutes);
        }
        else {
            $path = implode($directorySeparator, $absolutes);
        }

        return $path;
    }

    private function isRelative(string $path): bool
    {
        // An absolute path should either:
        // - Start with a slash (unix)
        // - Start with a double backslash (network paths on Windows)
        // - Have a colon on the second position (Windows)
        return !str_starts_with($path, self::SLASH)
            && !str_starts_with($path, self::DOUBLE_BACKSLASH)
            && substr($path, 1, 1) !== ':';
    }
}
