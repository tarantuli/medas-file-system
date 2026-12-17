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

/**
 * Reads parts of a file from any position, without loading all of it. It's meant for binary files, so positions and
 * lengths are in bytes.
 *
 * @state Keeps the file open and remembers the position in it, for as long as the object exists.
 */
class StreamReader
{
    /** @var resource */
    private $fh;

    private readonly string $fileName;

    /**
     * @throws Exceptions\FailedToOpenFile When the file doesn't exist or can't be read.
     */
    public function __construct(string $fileName)
    {
        $this->fileName = $fileName;
        $this->fh = @fopen($fileName, 'rb');

        if ($this->fh === false) {
            throw new Exceptions\FailedToOpenFile($fileName);
        }
    }

    public function __destruct()
    {
        if (is_resource($this->fh)) {
            fclose($this->fh);
        }
    }

    /**
     * Goes to a position, and returns whether that worked. A position after the end of the file works too.
     *
     * @param int $pos From the start of the file, or from the end of it when negative
     */
    public function seek(int $pos): bool
    {
        if (!is_resource($this->fh)) {
            throw new Exceptions\StreamClosed($this->fileName);
        }

        if ($pos >= 0) {
            return 0 === fseek($this->fh, $pos);
        }
        else {
            return 0 === fseek($this->fh, $pos, SEEK_END);
        }
    }

    /**
     * Skips a number of bytes, or goes back with a negative number, and returns whether that worked.
     */
    public function forward(int $bytes): bool
    {
        if (!is_resource($this->fh)) {
            throw new Exceptions\StreamClosed($this->fileName);
        }

        return 0 === fseek($this->fh, $bytes, SEEK_CUR);
    }

    /**
     * Returns the position, from the start of the file.
     */
    public function current(): int
    {
        if (!is_resource($this->fh)) {
            throw new Exceptions\StreamClosed($this->fileName);
        }

        $position = ftell($this->fh);

        if ($position === false) {
            throw new Exceptions\FailedToGetStreamPosition($this->fileName);
        }

        return $position;
    }

    /**
     * Returns the next bytes and moves the position past them. Near the end of the file, there may be fewer than
     * `$bytes`.
     */
    public function read(int $bytes): string
    {
        if (!is_resource($this->fh)) {
            throw new Exceptions\StreamClosed($this->fileName);
        }

        $contents = fread($this->fh, $bytes);

        if ($contents === false) {
            throw new Exceptions\FailedToReadFromStream($this->fileName);
        }

        return $contents;
    }

    /**
     * @deprecated The file is only opened for reading, so this always fails.
     * @throws Exceptions\FailedToWriteToStream Always.
     */
    public function write(string $contents): bool
    {
        if (!is_resource($this->fh)) {
            throw new Exceptions\StreamClosed($this->fileName);
        }

        $result = fwrite($this->fh, $contents);

        if ($result === false) {
            throw new Exceptions\FailedToWriteToStream($this->fileName);
        }

        return true;
    }
}
