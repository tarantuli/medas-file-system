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

use Medas\Core\{Attributes\Service, Interfaces\DirectoryCreator as DirectoryCreatorInterface};

/**
 * The default `DirectoryCreator`. New directories can be changed by their owner and read by everyone (`0755`).
 *
 * @notFor Paths that come from outside the application. It creates any directory it's asked to; check those with
 *         `PathValidator` first.
 */
#[Service]
readonly class DirectoryCreator implements DirectoryCreatorInterface
{
    /**
     * @throws Exceptions\CantCreateDirectoryException When the directory doesn't exist afterwards, for example because
     *                                                 it isn't allowed or a file has that name.
     */
    public function create(string $path): void
    {
        // Normalize path separators
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        // Check if already exists
        if (is_dir($path)) {
            return;
        }

        // Try to create with the recursive flag
        $success = @mkdir($path, 0755, true);

        if (!$success) {
            // Check if it was created by another process (race condition)
            if (is_dir($path)) {
                return;
            }

            throw new Exceptions\CantCreateDirectoryException($path, getcwd());
        }
    }
}
