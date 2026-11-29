<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Admin\Authorization;

/**
 * Distinguishes presentation sections for permissions without affecting their evaluation
 */
enum PermissionSection: string
{
    case System = 'system';
    case Modules = 'modules';
    case ContentTypes = 'content-types';
}
