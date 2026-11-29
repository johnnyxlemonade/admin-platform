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

namespace Lemonade\Admin\System\Users\Policies;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Editor\Contract\EditorAccessPolicyInterface;
use Lemonade\Admin\Editor\Contract\EditorLockBypassPolicyInterface;

/**
 * Defines a narrow self-service access and lock bypass for the user's own profile
 */
final readonly class UsersEditorAccessPolicy implements EditorAccessPolicyInterface, EditorLockBypassPolicyInterface
{
    /**
     * Sets the authorization source for the current user
     */
    public function __construct(private readonly AuthorizationService $authorization) {}

    /**
     * Allows users to load their own profile without the usual editor permission
     */
    public function loadAccessDecision(int $id): ?bool
    {
        return $this->selfServiceDecision($id);
    }

    /**
     * Allows saving a custom profile outside of the standard editor permissions
     */
    public function saveAccessDecision(int $id): ?bool
    {
        return $this->selfServiceDecision($id);
    }

    /**
     * Returns the explicit self-service decision only for the current user
     */
    public function selfServiceDecision(?int $id): ?bool
    {
        return $id !== null && $this->authorization->currentUserId() === $id ? true : null;
    }

    /**
     * Allows bypassing a foreign lock only when editing one's own profile
     */
    public function canBypassForeignLock(int $id): bool
    {
        return $this->selfServiceDecision($id) === true;
    }

    /**
     * Checks whether users can save their own profile outside the standard editor lock
     *
     * @param array<string, mixed> $payload
     */
    public function canSaveWithoutLock(int $id, array $payload): bool
    {
        if (!$this->canBypassForeignLock($id)) {
            return false;
        }

        $allowed = ['first_name', 'last_name', 'email', 'phone', 'active', 'local_password', 'version'];
        foreach ($payload as $field => $_value) {
            if (!is_string($field) || !in_array($field, $allowed, true)) {
                return false;
            }
        }

        return isset($payload['active']) && (string) $payload['active'] === '1';
    }
}
