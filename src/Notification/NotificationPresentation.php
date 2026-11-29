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

use Lemonade\Framework\Localization\TranslatorInterface;

/**
 * Describes the data for the administrative notification
 */
final readonly class NotificationPresentation
{
    /**
     * Handles the author value for the notification
     * @param array<string, mixed> $notification
     */
    public function author(array $notification, TranslatorInterface $translator): string
    {
        $name = trim((string) ($notification['author_first_name'] ?? '') . ' ' . (string) ($notification['author_last_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        $email = (string) ($notification['author_email'] ?? '');
        if ($email !== '') {
            return $email;
        }
        return $translator->get('admin.notifications.actor.unknownUser');
    }
}
