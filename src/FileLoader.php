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

use Medas\Core\{Attributes\Service, Interfaces\FileLoader as FileLoaderInterface};

/**
 * The default `FileLoader`. It only loads files from the allowed directories, and refuses files that a link brings in
 * from elsewhere.
 *
 * @see PathValidator
 */
#[Service]
readonly class FileLoader implements FileLoaderInterface
{
    public function __construct(
        /** Finds the PHP files. */
        private FileFinder    $fileFinder,

        /** Checks the directory, and every file in it. */
        private PathValidator $pathValidator,
    )
    {
    }

    /**
     * @throws Exceptions\PathNotInAllowedDirectory When the directory, or a file that a link in it points to, isn't in
     *                                              an allowed directory.
     * @throws Exceptions\PathTraversalAttempt When a link points to a file outside the directory.
     */
    public function load(string $directory): void
    {
        // Validate directory is allowed
        $validatedDir = $this->pathValidator->validate($directory);

        foreach ($this->fileFinder->findByExtension($validatedDir, 'php') as $fileName) {
            // Validate each file is still in the allowed directory
            $validatedFile = $this->pathValidator->validate($fileName);

            // Verify the file is actually in the original directory (prevent symlink attacks)
            if (!str_starts_with($validatedFile, rtrim($validatedDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new Exceptions\PathTraversalAttempt($fileName);
            }

            require_once $validatedFile;
        }
    }
}
