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

use Medas\FileSystem\{Exceptions\PathNotInAllowedDirectory, PathNormalizer, PathValidator};
use PHPUnit\Framework\TestCase;

class PathValidatorTest extends TestCase
{
    public function testAllowsTheBasePathAndWhatIsInIt(): void
    {
        $validator = new PathValidator(new PathNormalizer(), [__DIR__]);

        self::assertSame(__DIR__, $validator->validate(__DIR__));
        self::assertSame(__FILE__, $validator->validate(__FILE__));
    }

    public function testRefusesADirectoryWhoseNameOnlyStartsWithTheBasePath(): void
    {
        $validator = new PathValidator(new PathNormalizer(), [__DIR__]);

        $this->expectException(PathNotInAllowedDirectory::class);

        $validator->validate(__DIR__ . '-private' . DIRECTORY_SEPARATOR . 'secret.txt');
    }
}
