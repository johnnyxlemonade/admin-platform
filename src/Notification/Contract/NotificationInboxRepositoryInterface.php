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

namespace Lemonade\Admin\Notification\Contract;

use Lemonade\Admin\Notification\NotificationRecipientIdentity;

/**
 * Defines persistence operations for the administrator's notification inbox
 */
interface NotificationInboxRepositoryInterface
{
    /**
     * Returns a single notification page visible to the specified recipient
     *
     * @return array{rows:list<array{id:int,type:string,title:string,message:string,created_at:string,read_at:string|null,author_first_name:string|null,author_last_name:string|null,author_email:string|null}>,hasMore:bool}
     */
    public function inboxPageForRecipient(NotificationRecipientIdentity $recipient, int $page, int $perPage): array;

    /**
     * Counts the number of unread notifications visible to a specific recipient
     */
    public function unreadCountForRecipient(NotificationRecipientIdentity $recipient): int;

    /**
     * Verifies whether the recipient has at least one visible, unread notification
     */
    public function hasUnreadForRecipient(NotificationRecipientIdentity $recipient): bool;

    /**
     * Marks a specific notification as read for the recipient
     */
    public function markReadForRecipient(int $notificationId, NotificationRecipientIdentity $recipient): bool;

    /**
     * Marks all visible notifications for the recipient as read
     */
    public function markAllReadForRecipient(NotificationRecipientIdentity $recipient): int;
}
