<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\FileSystemTest\Functional;

use Medas\FileSystem\{DirectoryCreator, FileFinder};
use PHPUnit\Framework\TestCase;

class DirectoryManagerTest extends TestCase
{
    public function testFindByExtension(): void
    {
        $fileFinder = service(FileFinder::class);
        $files = iterator_to_array($fileFinder->findByExtension(__DIR__, 'php'));

        $this->assertContains(__FILE__, $files);
    }

    public function testCreateDirectory(): void
    {
        $directoryCreator = service(DirectoryCreator::class);
        $path = __DIR__ . '/test-directory';

        if (file_exists($path)) {
            rmdir($path);
        }

        $directoryCreator->create($path);

        self::assertDirectoryExists($path);

        if (file_exists($path)) {
            rmdir($path);
        }
    }
}
