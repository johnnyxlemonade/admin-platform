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

namespace Lemonade\Admin\System\Notifications\Actions;

/**
 * Delegates the reset of the display for selected active notifications to their recipients
 */
final class NotificationsBulkResetDisplayAction extends NotificationBulkAction
{
    /**
     * Passes the selection for the display reset lifecycle operation
     *
     * @param list<int> $ids
     */
    protected function perform(array $ids): void
    {
        $this->lifecycle()->resetDisplayBatch($ids);
    }

    /**
     * Determines the result of the bulk display reset
     */
    protected function messageKey(): string
    {
        return 'notifications.actions.bulk_display_reset';
    }
}
