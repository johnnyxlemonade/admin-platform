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

namespace Lemonade\Admin\DataGrid\Action;

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Assigns shared keys to actions for the administration interface icons
 */
final readonly class DataGridRowActionIcon
{
    /**
     * Returns the icon corresponding to the shared action key
     */
    public static function forKey(string $key): ?AdminIcon
    {
        return match ($key) {
            'edit' => AdminIcon::PencilSquare,
            'enable', 'activate' => AdminIcon::CheckCircle,
            'disable', 'deactivate' => AdminIcon::PauseCircle,
            'delete', 'remove' => AdminIcon::Trash3,
            'restore', 'reset-display', 'mfa-reset' => AdminIcon::ArrowCounterclockwise,
            'move-up' => AdminIcon::ArrowUp,
            'move-down' => AdminIcon::ArrowDown,
            'set-default' => AdminIcon::Star,
            'open', 'detail' => AdminIcon::BoxArrowUpRight,
            'view' => AdminIcon::Eye,
            'settings' => AdminIcon::Gear,
            'install' => AdminIcon::Boxes,
            default => null,
        };
    }
}
