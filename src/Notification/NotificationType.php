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

namespace Lemonade\Admin\Notification;

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Defines the supported types of administrative notifications
 */
enum NotificationType: string
{
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Important = 'important';

    /**
     * Handles the value for the notification icon
     */
    public function icon(): AdminIcon
    {
        return match ($this) {
            self::Info => AdminIcon::InfoCircle,self::Success => AdminIcon::CheckCircle,self::Warning => AdminIcon::ExclamationTriangle,self::Important => AdminIcon::ExclamationCircle,
        };
    }
}
