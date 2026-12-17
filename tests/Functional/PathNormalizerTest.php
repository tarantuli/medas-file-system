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

use Medas\FileSystem\PathNormalizer;
use PHPUnit\Framework\TestCase;

class PathNormalizerTest extends TestCase
{
    public function testBasics(): void
    {
        $currentDirPlusVarPlusTest = __DIR__
            . DIRECTORY_SEPARATOR
            . 'var'
            . DIRECTORY_SEPARATOR
            . 'test';

        self::assertEquals($currentDirPlusVarPlusTest, $this->normalize('var/test'));
        self::assertEquals($currentDirPlusVarPlusTest, $this->normalize('./var/test'));
        self::assertEquals($currentDirPlusVarPlusTest, $this->normalize('higher/../var/test'));
        self::assertEquals($currentDirPlusVarPlusTest, $this->normalize('var//test'));
        self::assertEquals($currentDirPlusVarPlusTest, $this->normalize('var/./test'));
        self::assertEquals('/var/log/test', $this->normalize('/var/log/test'));
        self::assertEquals('\\\\var\\log\\test', $this->normalize('\\\\var\\log\\test'));
    }

    private function normalize(
        string      $path,
        string      $directorySeparator = DIRECTORY_SEPARATOR,
        string|null $workingDirectory = null,
    ): string
    {
        $workingDirectory ??= __DIR__;

        return service(PathNormalizer::class)->normalize(
            $path,
            $directorySeparator,
            $workingDirectory
        );
    }
}
