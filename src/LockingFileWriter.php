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

/**
 * Reads and writes whole files in such a way that processes don't get in each other's way: nobody reads a file that's
 * only half written, and two writes don't mix. Any number of processes can read a file at the same time.
 *
 * @assumes Every process that uses the file does so through this class, with the same lock directory. The lock doesn't
 *          stop anything else from using the file.
 * @assumes The application binds `$lockDirectory` with `addManualBinding()`. There's no config option for it, so the
 *          service manager can't create this service otherwise.
 * @sideEffect Creates the lock directory if it doesn't exist, and an empty `.lock` file in it for every file that's
 *             used. Those stay there.
 * @notFor Changing a file based on what's in it. The lock is released between `read()` and `write()`, so another
 *         process can write in between.
 * @see PathValidator
 */
#[Service]
readonly class LockingFileWriter
{
    public function __construct(
        /** Checks every path before it's used. */
        private PathValidator $pathValidator,

        /** Where the lock files go. Visitors of a website shouldn't be able to reach it. */
        private string        $lockDirectory,

        /** How many seconds to wait for a lock. */
        #[ConfigValue(ConfigOptions\LockMaxRetryTime::class)]
        private float         $lockMaxRetryTime = 1.0,
    )
    {
        if (!is_dir($this->lockDirectory)) {
            new DirectoryCreator()->create($this->lockDirectory);
        }
    }

    /**
     * Returns the contents of the file, after waiting for any process that's writing to it.
     *
     * @throws Exceptions\PathNotInAllowedDirectory When the path isn't in an allowed directory.
     * @throws Exceptions\PathTraversalAttempt When the path has `..` in it.
     * @throws Exceptions\FailedToAcquireLockOnFile When another process keeps the file locked for too long.
     * @throws Exceptions\FailedToReadFile When the file doesn't exist or can't be read.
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
     * Replaces the contents of the file, or adds to the end of it, after waiting for any process that's using it. The
     * file is created if it doesn't exist, but its directory isn't.
     *
     * @throws Exceptions\PathNotInAllowedDirectory When the path isn't in an allowed directory.
     * @throws Exceptions\PathTraversalAttempt When the path has `..` in it.
     * @throws Exceptions\FailedToAcquireLockOnFile When another process keeps the file locked for too long.
     * @throws Exceptions\FailedToWriteFile When the file can't be written.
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
