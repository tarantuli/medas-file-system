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

class FailedToAcquireLockOnFile extends BaseException
{
    public function __construct(string $type, string $path)
    {
        parent::__construct($type, $path);
    }

    public function pattern(): string
    {
        return 'failed to acquire %s lock on file %s';
    }
}
