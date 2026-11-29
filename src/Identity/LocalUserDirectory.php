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

namespace Lemonade\Admin\Identity;

use Lemonade\Framework\Database\Database;

/**
 * Provides existing local users for secure entity assignment
 */
final readonly class LocalUserDirectory
{
    /**
     * Sets the canonical storage location for local users
     */
    public function __construct(private Database $database) {}

    /**
     * Returns non-deleted users sorted for owner selection
     *
     * @return list<array{id:int,label:string}>
     */
    public function assignableUsers(): array
    {
        $users = [];
        foreach ($this->database->select(
            'SELECT id, first_name, last_name, email FROM system_user WHERE deleted_at IS NULL ORDER BY last_name, first_name, email, id',
        ) as $row) {
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));
            $label = $name === '' ? $email : ($email === '' ? $name : $name . ' (' . $email . ')');
            $users[] = [
                'id' => (int) $row['id'],
                'label' => $label === '' ? '#' . (int) $row['id'] : $label,
            ];
        }

        return $users;
    }

    /**
     * Verifies the existence of a non-deleted local user
     */
    public function exists(int $userId): bool
    {
        return $userId > 0 && $this->database->select(
            'SELECT 1 FROM system_user WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$userId],
        ) !== [];
    }
}
