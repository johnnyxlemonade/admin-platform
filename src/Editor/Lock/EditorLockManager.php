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

namespace Lemonade\Admin\Editor\Lock;

use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Framework\Database\Database;
use Throwable;

/**
 * Processes the data required for the administrative editor
 */
final readonly class EditorLockManager
{
    private const int EXPIRATION_SECONDS = 1200;

    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private Database $database,
        private CurrentUserProvider $currentUser,
        private EditorLockOwnerReleaserInterface $ownerReleaser,
    ) {}

    /**
     * Acquires the record lock for the current user
     */
    public function acquire(string $resourceType, string $resourceId): EditorLockAcquisition
    {
        $identity = $this->currentIdentity();
        if ($identity === null) {
            return new EditorLockAcquisition(false);
        }

        $this->deleteExpired();

        return $this->database->transaction(
            fn(): EditorLockAcquisition => $this->acquireForIdentity($resourceType, $resourceId, $identity),
        );
    }

    /**
     * Replaces the current user's previous editor reservation with the requested editor lock
     */
    public function acquireEditor(string $resourceType, string $resourceId): EditorLockAcquisition
    {
        $identity = $this->currentIdentity();
        if ($identity === null) {
            return new EditorLockAcquisition(false);
        }

        $this->deleteExpired();

        return $this->database->transaction(function () use ($resourceType, $resourceId, $identity): EditorLockAcquisition {
            $this->database->statement(
                'DELETE FROM admin_editor_lock WHERE owner_key = ? AND (resource_type <> ? OR resource_id <> ?)',
                [$identity->key(), $resourceType, $resourceId],
            );

            return $this->acquireForIdentity($resourceType, $resourceId, $identity);
        });
    }

    /**
     * Verifies that the current user owns the record lock
     */
    public function assertOwned(string $resourceType, string $resourceId): void
    {
        if (!$this->refresh($resourceType, $resourceId)) {
            throw new EditorLockException('Editor lock is not owned by the current user.');
        }
    }

    /**
     * Determines whether the `allowsaction` flag is set
     */
    public function allowsAction(string $resourceType, string $resourceId): bool
    {
        $this->deleteExpired();
        $identity = $this->currentIdentity();
        $ownerKey = $this->ownerKey($resourceType, $resourceId);

        return $ownerKey === null || ($identity !== null && $ownerKey === $identity->key());
    }

    /**
     * Handles the conflict value in the editor configuration
     */
    public function conflict(string $resourceType, string $resourceId): ?EditorLockOwner
    {
        $this->deleteExpired();
        $rows = $this->lockRows($resourceType, $resourceId);
        if ($rows === []) {
            return null;
        }
        $identity = $this->currentIdentity();

        return $identity !== null && (string) $rows[0]['owner_key'] === $identity->key() ? null : $this->owner($rows[0]);
    }

    /**
     * Extends the validity of records locked by the current user
     */
    private function refresh(string $resourceType, string $resourceId): bool
    {
        $this->deleteExpired();
        $identity = $this->currentIdentity();

        if ($identity === null) {
            return false;
        }

        $this->touch($resourceType, $resourceId, $identity->key());

        return $this->ownerKey($resourceType, $resourceId) === $identity->key();
    }

    /**
     * Releases the record lock held by the current user
     */
    public function release(string $resourceType, string $resourceId): bool
    {
        $identity = $this->currentIdentity();

        return $identity !== null && $this->database->statement('DELETE FROM admin_editor_lock WHERE resource_type = ? AND resource_id = ? AND owner_key = ?', [$resourceType, $resourceId, $identity->key()]) === 1;
    }

    /**
     * Handles the releaseallforcurrentuser value in the editor configuration
     */
    public function releaseAllForCurrentUser(): void
    {
        $this->deleteExpired();
        $identity = $this->currentIdentity();
        if ($identity !== null) {
            $this->database->statement('DELETE FROM admin_editor_lock WHERE owner_key = ?', [$identity->key()]);
        }
    }

    /**
     * Handles the releaseownedbyuser value in the editor configuration
     */
    public function releaseOwnedByUser(int $userId): void
    {
        $this->ownerReleaser->releaseOwnedByUser($userId);
    }

    /**
     * Extends every active editor lock owned by the current user
     */
    public function heartbeatCurrentUser(): void
    {
        $this->deleteExpired();
        $identity = $this->currentIdentity();
        if ($identity !== null) {
            $this->database->statement(
                'UPDATE admin_editor_lock SET updated_at = ? WHERE owner_key = ?',
                [$this->now(), $identity->key()],
            );
        }
    }

    /**
     * Acquires one resource for an already resolved identity inside the caller's transaction
     */
    private function acquireForIdentity(string $resourceType, string $resourceId, EditorLockIdentity $identity): EditorLockAcquisition
    {
        $rows = $this->lockRows($resourceType, $resourceId, true);
        if ($rows !== [] && (string) $rows[0]['owner_key'] !== $identity->key()) {
            return new EditorLockAcquisition(false, $this->owner($rows[0]));
        }
        if ($rows === []) {
            try {
                $this->database->statement('INSERT INTO admin_editor_lock (resource_type, resource_id, owner_key, owner_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)', [$resourceType, $resourceId, $identity->key(), $identity->localUserId(), $this->now(), $this->now()]);
            } catch (Throwable) {
                $retry = $this->lockRows($resourceType, $resourceId);
                if ($retry === [] || (string) $retry[0]['owner_key'] !== $identity->key()) {
                    return new EditorLockAcquisition(false, $retry === [] ? null : $this->owner($retry[0]));
                }
            }
        }
        $this->touch($resourceType, $resourceId, $identity->key());

        return new EditorLockAcquisition(true);
    }

    /**
     * Physically removes abandoned locks after the Admin idle timeout
     */
    private function deleteExpired(): void
    {
        $this->database->statement(
            'DELETE FROM admin_editor_lock WHERE updated_at < ?',
            [date('Y-m-d H:i:s', time() - self::EXPIRATION_SECONDS)],
        );
    }

    /**
     * Handles the "touch" value in the editor configuration
     */
    private function touch(string $resourceType, string $resourceId, string $ownerKey): int
    {
        return $this->database->statement('UPDATE admin_editor_lock SET updated_at = ? WHERE resource_type = ? AND resource_id = ? AND owner_key = ?', [$this->now(), $resourceType, $resourceId, $ownerKey]);
    }

    /**
     * Handles the ownerKey value in the editor configuration
     */
    private function ownerKey(string $resourceType, string $resourceId): ?string
    {
        $rows = $this->database->select(
            'SELECT owner_key FROM admin_editor_lock WHERE resource_type = ? AND resource_id = ? LIMIT 1',
            [$resourceType, $resourceId],
        );

        return $rows === [] ? null : (string) $rows[0]['owner_key'];
    }

    /**
     * Handles the `lockrows` value in the editor configuration
     * @return list<array<string,mixed>>
     */
    private function lockRows(string $resourceType, string $resourceId, bool $forUpdate = false): array
    {
        return $this->database->select('SELECT l.owner_key, l.owner_user_id, u.first_name, u.last_name, u.email FROM admin_editor_lock l LEFT JOIN system_user u ON u.id = l.owner_user_id WHERE l.resource_type = ? AND l.resource_id = ? LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : ''), [$resourceType, $resourceId]);
    }

    /**
     * Handles the current identity value in the editor configuration
     */
    private function currentIdentity(): ?EditorLockIdentity
    {
        $user = $this->currentUser->currentUser();

        return $user === null ? null : EditorLockIdentity::local($user);
    }

    /**
     * Handles the value of the owner in the editor configuration
     * @param array<string, mixed> $row
     */
    private function owner(array $row): EditorLockOwner
    {
        if ($row['owner_user_id'] === null) {
            return new EditorLockOwner(null, 'Neznámý uživatel');
        }
        $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));

        return new EditorLockOwner((int) $row['owner_user_id'], $name !== '' ? $name : (string) $row['email']);
    }

    /**
     * Handles the 'now' value in the editor configuration
     */
    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
