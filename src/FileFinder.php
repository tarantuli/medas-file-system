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

use Medas\Core\{Attributes\Service, Interfaces\FileFinder as FileFinderInterface};

/**
 * The default `FileFinder`. It returns each file as soon as it's found, so a large directory doesn't fill the memory.
 *
 * The files come in the order of the file system, so sort them when the order matters. Paths start with the directory
 * as it was given, and have the separator of the operating system after that. A pattern that looks for a directory
 * should match both `/` and `\`.
 *
 * @assumes No link in the directory leads back to a directory above it. Links are followed, so it would go round in
 *          circles.
 * @notFor Checking whether the directory may be read; use `PathValidator` for that.
 */
#[Service]
readonly class FileFinder implements FileFinderInterface
{
    /**
     * @throws Exceptions\CannotOpenDirectory When the directory, or one in it, can't be read. This only happens once
     *                                        the result is used, and not when calling this method.
     */
    public function find(string $directory, string $matchPattern, string|null $ignorePattern = null): \Generator
    {
        $handle = @opendir($directory);

        if ($handle === false) {
            throw new Exceptions\CannotOpenDirectory($directory);
        }

        try {
            while (false !== $entry = readdir($handle)) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $entry = $directory . DIRECTORY_SEPARATOR . $entry;

                // Not file_exists($entry . '/..'): paths are normalised lexically on Windows (and some other file
                // systems), where "file/.." is simply the parent directory, so every file would be taken for a directory
                if (is_dir($entry)) {
                    yield from $this->find($entry, $matchPattern, $ignorePattern);
                    continue;
                }

                if (preg_match($matchPattern, $entry)) {
                    if ($ignorePattern && preg_match($ignorePattern, $entry)) {
                        continue;
                    }

                    yield $entry;
                }
            }
        }
        finally {
            // Always close the directory handle
            closedir($handle);
        }
    }

    public function findByExtension(
        string      $directory,
        string      $extension,
        string|null $ignorePattern = null
    ): \Generator
    {
        return $this->find($directory, sprintf('/\.%s$/i', preg_quote($extension)), $ignorePattern);
    }
}
