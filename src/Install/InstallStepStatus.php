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

namespace Lemonade\Admin\Install;

/**
 * Vymezuje vysledne stavy instalacniho kroku
 */
enum InstallStepStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Success = 'success';
    case Error = 'error';
    case Skipped = 'skipped';
}
