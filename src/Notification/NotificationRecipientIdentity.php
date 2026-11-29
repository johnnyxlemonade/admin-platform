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

use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Describes the data for the administrative notification
 */
final readonly class NotificationRecipientIdentity
{
    /**
     * Configures the dependencies required for notification processing
     * @param list<string> $roleCodes
     */
    private function __construct(private string $key, private int $localUserId, private array $roleCodes) {}

    /**
     * Processes the value of local for notifications
     * @param list<string> $roleCodes
     */
    public static function local(AuthenticatedUser $user, array $roleCodes): self
    {
        return new self('user:' . $user->id(), $user->id(), array_values(array_unique($roleCodes)));
    }

    /**
     * Processes the value of the key for the notification
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Processes the localUserId value for notifications
     */
    public function localUserId(): int
    {
        return $this->localUserId;
    }

    /**
     * Handles role codes for notifications
     * @return list<string>
     */
    public function roleCodes(): array
    {
        return $this->roleCodes;
    }
}
