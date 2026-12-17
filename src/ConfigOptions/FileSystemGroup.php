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

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup};

/**
 * The `file-system` group of config options.
 */
#[Service]
readonly class FileSystemGroup implements ConfigGroup
{
    public function parent(): ConfigGroup|null
    {
        return null;
    }

    public function name(): string
    {
        return 'file-system';
    }
}
