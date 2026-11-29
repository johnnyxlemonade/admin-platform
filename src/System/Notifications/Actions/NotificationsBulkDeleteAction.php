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
 * Delegates the soft deletion of selected management notifications
 */
final class NotificationsBulkDeleteAction extends NotificationBulkAction
{
    /**
     * Passes the selection to the soft delete lifecycle operation
     *
     * @param list<int> $ids
     */
    protected function perform(array $ids): void
    {
        $this->lifecycle()->deleteBatch($ids);
    }

    /**
     * Determines the result of the bulk soft delete
     */
    protected function messageKey(): string
    {
        return 'notifications.actions.bulk_deleted';
    }
}
