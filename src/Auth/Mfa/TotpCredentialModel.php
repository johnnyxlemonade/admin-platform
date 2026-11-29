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

namespace Lemonade\Admin\Auth\Mfa;

use Lemonade\Framework\Database\Database;

/**
 * Stores and retrieves encrypted TOTP credentials for local users
 */
final readonly class TotpCredentialModel
{
    /**
     * Configures database access for TOTP credentials
     */
    public function __construct(private Database $database) {}

    /**
     * Loads the user's credential without locking
     *
     * @return array<string,mixed>|null
     */
    public function find(int $userId): ?array
    {
        $rows = $this->database->select(
            'SELECT * FROM system_user_totp WHERE user_id = ? LIMIT 1',
            [$userId],
        );

        return $rows[0] ?? null;
    }

    /**
     * Loads the local user's credential under an exclusive lock
     *
     * The caller must open a transaction over the same database connection prior to this operation
     *
     * @return array<string,mixed>|null
     */
    public function findForUpdate(int $userId): ?array
    {
        $rows = $this->database->select(
            'SELECT * FROM system_user_totp WHERE user_id = ? LIMIT 1 FOR UPDATE',
            [$userId],
        );

        return $rows[0] ?? null;
    }

    /**
     * Saves a new, incomplete enrollment without canceling an existing credential
     */
    public function storePendingEnrollment(int $userId, string $ciphertext, string $startedAt, string $expiresAt, string $updatedAt): void
    {
        $this->database->statement(
            'INSERT INTO system_user_totp(user_id,pending_secret_ciphertext,enrollment_started_at,enrollment_expires_at,created_at,updated_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE pending_secret_ciphertext=VALUES(pending_secret_ciphertext), enrollment_started_at=VALUES(enrollment_started_at), enrollment_expires_at=VALUES(enrollment_expires_at), updated_at=VALUES(updated_at)',
            [$userId, $ciphertext, $startedAt, $expiresAt, $startedAt, $updatedAt],
        );
    }

    /**
     * Removes only the partially completed enrollment that is no longer valid
     */
    public function clearExpiredPendingEnrollment(int $userId, string $updatedAt): void
    {
        $this->database->statement(
            'UPDATE system_user_totp SET pending_secret_ciphertext=NULL,enrollment_started_at=NULL,enrollment_expires_at=NULL,updated_at=? WHERE user_id=?',
            [$updatedAt, $userId],
        );
    }

    /**
     * Activates the verified pending credential and records the consumed TOTP step
     */
    public function activatePendingCredential(int $userId, ?int $timeStep, string $enabledAt, string $updatedAt): void
    {
        $this->database->statement(
            'UPDATE system_user_totp SET secret_ciphertext=pending_secret_ciphertext,pending_secret_ciphertext=NULL,enrollment_started_at=NULL,enrollment_expires_at=NULL,enabled_at=?,last_consumed_time_step=?,updated_at=? WHERE user_id=?',
            [$enabledAt, $timeStep, $updatedAt, $userId],
        );
    }

    /**
     * Successfully records the use of a TOTP (Time-based One-Time Password) step for replay protection
     */
    public function consumeTimeStep(int $userId, int $timeStep, string $updatedAt): void
    {
        $this->database->statement(
            'UPDATE system_user_totp SET last_consumed_time_step=?,updated_at=? WHERE user_id=?',
            [$timeStep, $updatedAt, $userId],
        );
    }

    /**
     * Revokes both active and in-progress credentials and records the revocation time
     */
    public function revoke(int $userId, string $revokedAt, string $updatedAt): void
    {
        $this->database->statement(
            'UPDATE system_user_totp SET secret_ciphertext=NULL,pending_secret_ciphertext=NULL,enrollment_started_at=NULL,enrollment_expires_at=NULL,enabled_at=NULL,last_consumed_time_step=NULL,last_revoked_at=?,updated_at=? WHERE user_id=?',
            [$revokedAt, $updatedAt, $userId],
        );
    }
}
