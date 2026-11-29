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
 * Delegates the activation of selected notifications and resets their display to recipients
 */
final class NotificationsBulkActivateAction extends NotificationBulkAction
{
    /**
     * Passes the selection for the activation lifecycle operation with a reset of the display
     *
     * @param list<int> $ids
     */
    protected function perform(array $ids): void
    {
        $this->lifecycle()->activateAndResetDisplayBatch($ids);
    }

    /**
     * Determines the result of bulk activation
     */
    protected function messageKey(): string
    {
        return 'notifications.actions.bulk_activated';
    }
}
