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

namespace Lemonade\Admin\Auth;

use Lemonade\Framework\Database\Database;

/**
 * Provides the data required for user authentication
 */
final readonly class LocalAuthenticationProvider
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(private readonly Database $database) {}

    /**
     * Verifies login credentials and returns the result of the attempt
     */
    public function authenticate(string $identifier, string $password): AuthenticationAttempt
    {
        $email = self::normalizeEmail($identifier);
        if ($email === '' || $password === '') {
            return AuthenticationAttempt::invalid();
        }

        $rows = $this->database->select(
            'SELECT id, email, password_hash, active FROM system_user WHERE email = ? AND deleted_at IS NULL LIMIT 1',
            [$email],
        );
        if ($rows === []) {
            return AuthenticationAttempt::invalid();
        }

        $row = $rows[0];
        $hash = $row['password_hash'] ?? null;
        if ($hash === null || !is_string($hash) || $hash === '' || !password_verify($password, $hash)) {
            return AuthenticationAttempt::invalid();
        }
        if ((int) ($row['active'] ?? 0) !== 1) {
            return AuthenticationAttempt::inactive();
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->database->statement(
                'UPDATE system_user SET password_hash = ?, updated_at = ? WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), (int) $row['id']],
            );
        }

        return AuthenticationAttempt::successful(new AuthenticatedUser((int) $row['id'], (string) $row['email']));
    }

    /**
     * Returns or processes the normalizeEmail value for identity verification
     */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    /**
     * Determines the password hash status
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
