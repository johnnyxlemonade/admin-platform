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

namespace Lemonade\Admin\Audit;

/**
 * Specifies the type of the audit event actor
 */
enum AuditActorType: string
{
    case User = 'user';
    case External = 'external';
    case Anonymous = 'anonymous';
    case System = 'system';
    case Cron = 'cron';
    case Migration = 'migration';
}
