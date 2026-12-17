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
readonly class LockingFileWriter
{
    public function __construct(
        private PathValidator $pathValidator,
        private string        $lockDirectory,

        #[ConfigValue(ConfigOptions\LockMaxRetryTime::class)]
        private float         $lockMaxRetryTime = 1.0,
    )
    {
        if (!is_dir($this->lockDirectory)) {
            new DirectoryCreator()->create($this->lockDirectory);
        }
    }

    /**
     * @throws Exceptions\FailedToAcquireLockOnFile When another process keeps the file locked for too long.
     */
    public function read(string $path): string
    {
        $validPath = $this->pathValidator->validate($path);

        return $this->whileLocked($validPath, LOCK_SH, function () use ($validPath): string {
            $contents = @file_get_contents($validPath);

            if ($contents === false) {
                throw new Exceptions\FailedToReadFile($validPath);
            }

            return $contents;
        });
    }

    /**
     * @throws Exceptions\FailedToAcquireLockOnFile When another process keeps the file locked for too long.
     */
    public function write(string $path, string $contents, bool $append = false): void
    {
        $validPath = $this->pathValidator->validate($path);

        $this->whileLocked(
            $validPath,
            LOCK_EX,
            function () use ($validPath, $contents, $append): void {
                $result = @file_put_contents($validPath, $contents, $append ? FILE_APPEND : 0);

                if ($result === false) {
                    throw new Exceptions\FailedToWriteFile($validPath);
                }
            });
    }

    private function whileLocked(string $path, int $lockType, \Closure $operation): mixed
    {
        // The lock is on a file of its own, because a lock on the target itself would get in the way of
        // `file_get_contents()` and `file_put_contents()` on Windows, where locks are mandatory.
        $lockPath = $this->lockDirectory . DIRECTORY_SEPARATOR . sha1($path) . '.lock';
        $lockFile = @fopen($lockPath, 'c');

        if ($lockFile === false) {
            throw new Exceptions\FailedToOpenFile($lockPath);
        }

        try {
            if (!$this->waitForLock($lockFile, $lockType)) {
                throw new Exceptions\FailedToAcquireLockOnFile(
                    $lockType === LOCK_SH ? 'shared' : 'exclusive',
                    $path
                );
            }

            return $operation();
        }
        finally {
            flock($lockFile, LOCK_UN);

            fclose($lockFile);
        }
    }

    /**
     * @param resource $lockFile
     */
    private function waitForLock(mixed $lockFile, int $lockType): bool
    {
        $deadline = microtime(true) + $this->lockMaxRetryTime;
        $pauseInMicroseconds = 5_000;

        while (!flock($lockFile, $lockType | LOCK_NB)) {
            $remainingMicroseconds = (int) (($deadline - microtime(true)) * 1_000_000);

            if ($remainingMicroseconds <= 0) {
                return false;
            }

            usleep(min($pauseInMicroseconds, $remainingMicroseconds));

            $pauseInMicroseconds = min($pauseInMicroseconds * 2, 250_000);
        }

        return true;
    }
}
