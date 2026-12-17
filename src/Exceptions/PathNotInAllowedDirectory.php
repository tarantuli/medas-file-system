<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\FileSystem\Exceptions;

use Medas\Core\Exceptions\BaseException;

class PathNotInAllowedDirectory extends BaseException
{
    public function __construct(string $path, array $allowedPaths)
    {
        parent::__construct($path, implode(', ', $allowedPaths));
    }

    public function pattern(): string
    {
        return 'Path %s is not in allowed directories: %s';
    }
}
