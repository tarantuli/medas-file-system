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
    Exceptions\FailedToAcquireLockOnFile,
    Exceptions\FailedToReadFile,
    LockingFileWriter,
    PathNormalizer,
    PathValidator
};
use PHPUnit\Framework\TestCase;

class LockingFileWriterTest extends TestCase
{
    private string $directory;
    private string $lockDirectory;
    private string $path;
    private LockingFileWriter $writer;

    public function testWritesAppendsAndReads(): void
    {
        $this->writer->write($this->path, 'first');
        $this->writer->write($this->path, ' second', append: true);

        self::assertSame('first second', $this->writer->read($this->path));

        $this->writer->write($this->path, 'third');

        self::assertSame('third', $this->writer->read($this->path));
    }

    public function testReadersShareTheLockButWritersWaitForIt(): void
    {
        $this->writer->write($this->path, 'original');

        $otherProcess = $this->holdLock(LOCK_SH);

        self::assertSame('original', $this->writer->read($this->path));

        try {
            $this->writer->write($this->path, 'changed');

            self::fail('The write went ahead while the file was locked');
        }
        catch (FailedToAcquireLockOnFile) {
            self::assertSame('original', file_get_contents($this->path));
        }

        fclose($otherProcess);

        $this->writer->write($this->path, 'changed');

        self::assertSame('changed', $this->writer->read($this->path));
    }

    public function testReadWaitsForAWriter(): void
    {
        $this->writer->write($this->path, 'original');

        $otherProcess = $this->holdLock(LOCK_EX);

        $this->expectException(FailedToAcquireLockOnFile::class);

        try {
            $this->writer->read($this->path);
        }
        finally {
            fclose($otherProcess);
        }
    }

    /** @return resource */
    private function holdLock(int $lockType): mixed
    {
        $lockFile = fopen(glob($this->lockDirectory . '/*.lock')[0], 'c');

        self::assertTrue(flock($lockFile, $lockType | LOCK_NB));

        return $lockFile;
    }

    public function testFailedReadReleasesTheLock(): void
    {
        try {
            $this->writer->read($this->path);

            self::fail('A missing file was read');
        }
        catch (FailedToReadFile) {
        }

        $this->writer->write($this->path, 'created');

        self::assertSame('created', $this->writer->read($this->path));
    }

    protected function setUp(): void
    {
        $this->directory = realpath(sys_get_temp_dir())
            . DIRECTORY_SEPARATOR
            . uniqid('medas-file-system-');

        $this->lockDirectory = $this->directory . DIRECTORY_SEPARATOR . 'locks';
        $this->path = $this->directory . DIRECTORY_SEPARATOR . 'example.txt';

        mkdir($this->directory);

        $this->writer = new LockingFileWriter(
            new PathValidator(new PathNormalizer(), [$this->directory]),
            $this->lockDirectory,
            0.05,
        );
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->lockDirectory . '/*'));

        rmdir($this->lockDirectory);

        array_map(unlink(...), glob($this->directory . '/*'));

        rmdir($this->directory);
    }
}
