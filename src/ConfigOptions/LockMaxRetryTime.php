<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\FileSystem\ConfigOptions;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

/**
 * Config option `file-system.lock-max-retry-time`: how many seconds `LockingFileWriter` waits for a file that another
 * process has locked.
 *
 * @see \Medas\FileSystem\LockingFileWriter
 */
#[Service]
readonly class LockMaxRetryTime implements ConfigOption
{
    public function __construct(
        private FileSystemGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'lock-max-retry-time';
    }

    public function description(): string
    {
        return 'Maximum number of seconds to spend retrying a file lock before throwing an exception';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): float
    {
        return 1.0;
    }
}
