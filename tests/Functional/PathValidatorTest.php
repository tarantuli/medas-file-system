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

use Medas\FileSystem\{
    Exceptions\PathNotInAllowedDirectory,
    Exceptions\PathTraversalAttempt,
    PathNormalizer,
    PathValidator
};
use PHPUnit\Framework\TestCase;

class PathValidatorTest extends TestCase
{
    private string|null $link = null;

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

    public function testAllowsAFileThatDoesNotExistYet(): void
    {
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'new' . DIRECTORY_SEPARATOR . 'file.txt';

        self::assertSame($path, new PathValidator(new PathNormalizer(), [__DIR__])->validate($path));
    }

    public function testRefusesANewFileBehindALinkToElsewhere(): void
    {
        $link = $this->createLink(dirname(__DIR__));

        $this->expectException(PathNotInAllowedDirectory::class);

        new PathValidator(new PathNormalizer(), [dirname($link)])->validate($link . DIRECTORY_SEPARATOR . 'new.txt');
    }

    public function testRefusesALinkToSomethingThatDoesNotExist(): void
    {
        $link = $this->createLink(__DIR__ . DIRECTORY_SEPARATOR . 'missing');

        $this->expectException(PathTraversalAttempt::class);

        new PathValidator(new PathNormalizer(), [dirname($link)])->validate($link);
    }

    public function testAllowsANewFileWhenTheBasePathIsALink(): void
    {
        $link = $this->createLink(__DIR__);

        self::assertSame(
            __DIR__ . DIRECTORY_SEPARATOR . 'new.txt',
            new PathValidator(new PathNormalizer(), [$link])->validate($link . DIRECTORY_SEPARATOR . 'new.txt')
        );
    }

    protected function tearDown(): void
    {
        if ($this->link === null) {
            return;
        }

        // On Windows, a link to a directory has to be removed as a directory
        @unlink($this->link) || @rmdir($this->link);

        rmdir(dirname($this->link));
    }

    private function createLink(string $target): string
    {
        $directory = realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . uniqid('medas-file-system-');

        mkdir($directory);

        $this->link = $directory . DIRECTORY_SEPARATOR . 'link';

        if (!@symlink($target, $this->link)) {
            self::markTestSkipped('Creating links needs developer mode or administrator rights on Windows');
        }

        return $this->link;
    }
}
