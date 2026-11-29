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

use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Framework\Database\Database;

/**
 * Describes the data for the administrative notification
 */
class NotificationRecipientIdentityResolver
{
    /**
     * Configures the dependencies required for notification processing
     */
    public function __construct(private readonly CurrentUserProvider $current, private readonly Database $database) {}

    /**
     * Processes the current value for notifications
     */
    public function current(): ?NotificationRecipientIdentity
    {
        $user = $this->current->currentUser();
        if ($user !== null) {
            $roles = $this->database->select('SELECT r.code FROM system_user_role ur JOIN system_role r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.deleted_at IS NULL ORDER BY r.code', [$user->id()]);

            return NotificationRecipientIdentity::local($user, array_map(static fn(array $role): string => (string) $role['code'], $roles));
        }

        return null;
    }
}
