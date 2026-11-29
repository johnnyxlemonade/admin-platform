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
 * Defines the interface for authorization verification
 */
interface AuthorizationResolverInterface
{
    /**
     * Verifies if the user is a super administrator
     */
    public function isSuperAdmin(AuthenticatedUser $user): bool;

    /**
     * Verifies if the role is superadmin
     */
    public function isSuperAdminRole(int $roleId): bool;

    /**
     * Verifies the existence of a role
     */
    public function roleExists(int $roleId): bool;

    /**
     * Verifies the existence of the specified permissions
     *
     * @param list<string> $permissionCodes
     */
    public function permissionCodesExist(array $permissionCodes): bool;

    /**
     * Returns the effective permissions for the user
     *
     * @return list<string>
     */
    public function effectivePermissionsForUser(AuthenticatedUser $user): array;

    /**
     * Returns the effective permissions for a role
     *
     * @return list<string>
     */
    public function effectivePermissionsForRole(int $roleId): array;

    /**
     * Returns the permissions for the specified roles
     *
     * @param list<int> $roleIds
     * @return array<int, list<string>>
     */
    public function permissionCodesForRoles(array $roleIds): array;

    /**
     * Returns the effective permissions details for the user
     *
     * @return list<array{code:string,name_key:string,module_code:string}>
     */
    public function effectivePermissionDetailsForUser(AuthenticatedUser $user): array;

    /**
     * Returns effective role permissions details
     *
     * @return list<array{code:string,name_key:string,module_code:string}>
     */
    public function effectivePermissionDetailsForRole(int $roleId): array;
}
