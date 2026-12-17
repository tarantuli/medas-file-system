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

use Medas\Core\Attributes\{ConfigValue, Service};

#[Service]
readonly class PathValidator
{
    public function __construct(
        private PathNormalizer $pathNormalizer,

        #[ConfigValue(ConfigOptions\AllowedBasePaths::class)]
        private array          $allowedBasePaths = [],
    )
    {
    }

    /**
     * Validates that a path is within allowed directories
     *
     * @throws Exceptions\PathTraversalAttempt
     * @throws Exceptions\PathNotInAllowedDirectory
     */
    public function validate(string $path): string
    {
        // Check for path traversal attempts
        if (str_contains($path, '..')) {
            throw new Exceptions\PathTraversalAttempt($path);
        }

        // Normalize path separators
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        $realPath = $this->resolve($path);

        // Check against allowed base paths
        if (empty($this->allowedBasePaths)) {
            // No restrictions configured - allow all but warn
            trigger_error(
                'PathValidator has no allowed base paths configured - all paths are allowed!',
                E_USER_WARNING
            );

            return $realPath;
        }

        foreach ($this->allowedBasePaths as $basePath) {
            $realBase = realpath($basePath);

            if ($realBase === false) {
                continue;
            }

            // The separator at the end keeps `/data` from also allowing `/data-private`
            $realBaseWithSeparator = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

            if ($realPath === $realBase || str_starts_with($realPath, $realBaseWithSeparator)) {
                return $realPath;
            }
        }

        throw new Exceptions\PathNotInAllowedDirectory($path, $this->allowedBasePaths);
    }

    /**
     * Returns the real path, also when the last part of it doesn't exist yet. Only looking at the text of such a path
     * would miss a symbolic link in the part that does exist, which can lead out of the allowed directories.
     */
    private function resolve(string $path): string
    {
        $existingPath = $this->pathNormalizer->normalize($path);
        $missingParts = [];

        while (($realPath = realpath($existingPath)) === false) {
            $parent = dirname($existingPath);

            // A link to something that doesn't exist: creating this file would create the target of the link
            if (is_link($existingPath)) {
                throw new Exceptions\PathTraversalAttempt($path);
            }

            if ($parent === $existingPath) {
                return $this->pathNormalizer->normalize($path);
            }

            array_unshift($missingParts, basename($existingPath));

            $existingPath = $parent;
        }

        if ($missingParts === []) {
            return $realPath;
        }

        return rtrim($realPath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . implode(DIRECTORY_SEPARATOR, $missingParts);
    }
}
