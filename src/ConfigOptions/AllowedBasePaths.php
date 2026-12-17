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
 * Config option `file-system.allowed-base-paths`: the directories that `PathValidator` allows, including everything in
 * them. The default is the working directory.
 *
 * @see \Medas\FileSystem\PathValidator
 */
#[Service]
readonly class AllowedBasePaths implements ConfigOption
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
        return 'allowed-base-paths';
    }

    public function description(): string
    {
        return 'Array of allowed base paths for file operations. Prevents path traversal attacks by restricting file access to these directories.';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): array
    {
        return [getcwd()];
    }
}
