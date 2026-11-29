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

namespace Lemonade\Admin\Authorization;

use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Defines the access boundaries for external user records
 */
final readonly class AuthorizationTargetPolicy
{
    public function __construct(private readonly AuthorizationService $authorization) {}

    public function canTargetUser(AuthenticatedUser $actor, AuthenticatedUser $target): bool
    {
        if ($this->authorization->isSuperAdmin($actor)) {
            return true;
        }
        if ($this->authorization->isSuperAdmin($target)) {
            return false;
        }
        $actorPermissions = array_fill_keys($this->authorization->effectivePermissionsForUser($actor), true);
        foreach ($this->authorization->effectivePermissionsForUser($target) as $permission) {
            if (!isset($actorPermissions[$permission])) {
                return false;
            }
        }

        return true;
    }
}
