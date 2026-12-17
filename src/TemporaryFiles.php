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

use Medas\Core\Attributes\Service;

/**
 * Creates files that are only needed for a moment, for example to give to another program. They're deleted when the
 * process ends.
 *
 * @assumes The process doesn't run for long. In a worker that keeps running, the files stay until it stops.
 * @sideEffect Creates files in the temporary directory of the system, and registers a shutdown function to delete them.
 *             When the process is killed, they stay.
 * @state Remembers the files it has created.
 */
#[Service]
class TemporaryFiles
{
    private array $temporaryFiles = [];

    public function __construct()
    {
        register_shutdown_function(fn() => $this->delete());
    }

    private function delete(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Creates a file with the given content, or an empty one, and returns its path.
     *
     * @param string|null $content
     * @throws Exceptions\CantCreateTemporaryFileException When the temporary directory can't be written to.
     */
    public function create($content = null): string
    {
        $tempFilename = tempnam(sys_get_temp_dir(), 'file');

        if ($tempFilename === false) {
            throw new Exceptions\CantCreateTemporaryFileException(sys_get_temp_dir());
        }

        $this->temporaryFiles[] = $tempFilename;

        if ($content !== null) {
            $fh = @fopen($tempFilename, 'w');

            if ($fh === false) {
                throw new Exceptions\FailedToOpenFile($tempFilename);
            }

            $result = fwrite($fh, $content);

            if ($result === false) {
                fclose($fh);

                throw new Exceptions\FailedToWriteFile($tempFilename);
            }

            fclose($fh);
        }

        return $tempFilename;
    }
}
