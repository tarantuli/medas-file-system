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

class FailedToWriteFile extends BaseException
{
    public function __construct(string $path)
    {
        parent::__construct($path, error_get_last()['message'] ?? 'Unknown error');
    }

    public function pattern(): string
    {
        return 'Failed to write to file %s: %s';
    }
}
