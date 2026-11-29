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
 * Delegates the activation of the notification management canonical lifecycle service
 */
final class NotificationsActivateAction extends NotificationLifecycleAction
{
    protected function mutate(int $id): void
    {
        $this->lifecycle()->activate($id);
    }

    protected function messageKey(): string
    {
        return 'notifications.actions.activated';
    }
}
