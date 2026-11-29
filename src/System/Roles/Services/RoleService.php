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

namespace Lemonade\Admin\System\Roles\Services;

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Authorization\AuthorizationDelegationPolicy;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Authorization\PermissionDependencyResolver;
use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\System\Roles\Exceptions\RoleAuthorizationException;
use Lemonade\Admin\System\Roles\Exceptions\RoleNotFoundException;
use Lemonade\Admin\System\Roles\Models\RoleModel;
use RuntimeException;

/**
 * Manages authorized role variations, their permission sets, and protection against privilege escalation
 */
final readonly class RoleService
{
    /**
     * Configures persistence, authorization, delegation, and audited transaction mutations
     */
    public function __construct(
        private RoleModel $roles,
        private AuthorizationService $authorization,
        private AuthorizationDelegationPolicy $delegation,
        private CurrentPrincipalProviderInterface $principals,
        private PermissionCatalogRegistry $catalog,
        private PermissionDependencyResolver $dependencies,
        private TransactionalEventProcessor $events,
        private LocalActorGuard $actors,
    ) {}

    /**
     * Loads the role projection for the data grid
     *
     * @return QueryPage<array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,deleted_at:string|null,user_count:int}>
     */
    public function listForDataGrid(DataGridQuery $query): QueryPage
    {
        return $this->roles->listForDataGrid($query);
    }

    /**
     * Loads a role along with its associated permission set
     *
     * @return array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,permissions:list<string>}
     */
    public function detail(int $id): array
    {
        $role = $this->roles->findRole($id);
        if ($role === null) {
            throw new RoleNotFoundException('Role not found.');
        }

        return [...$role, 'permissions' => $this->authorization->effectivePermissionsForRole($id)];
    }

    /**
     * Creates a custom role with a catalog-valid, delegatable permission closure and audit trail
     *
     * @param list<string> $permissions
     */
    public function create(string $code, string $name, ?string $description, array $permissions): int
    {
        $actor = $this->authorizedActor('system.roles.create');
        $code = trim($code);
        if (preg_match('/^[a-z][a-z0-9._-]{1,99}$/', $code) !== 1 || $this->roles->codeExists($code)) {
            throw new RuntimeException('roles.validation.code');
        }
        if ($this->roles->nameExists($name)) {
            throw new RuntimeException('roles.validation.name_taken');
        }
        $permissions = $this->validatedPermissions($permissions);
        $this->assertPermissionsDelegable($actor, $permissions);

        $id = $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($code, $name, $description, $permissions): int {
            $id = $this->roles->createRole($code, $name, $description);
            $this->roles->replacePermissions($id, $permissions);
            $events->record(new DomainEvent('system.roles.created', 'system.roles', 'role', (string) $id, ['code' => $code, 'name' => $name]));
            if ($permissions !== []) {
                $events->record(new DomainEvent('system.roles.permissions_changed', 'system.roles', 'role', (string) $id, ['added' => $permissions, 'removed' => []]));
            }

            return $id;
        });
        $this->authorization->invalidate();

        return $id;
    }

    /**
     * Saves a role with root role protection, delegation, and custom effective edit permission
     *
     * @param list<string> $permissions
     */
    public function update(int $id, string $name, ?string $description, array $permissions): void
    {
        $actor = $this->authorizedActor('system.roles.edit');
        $role = $this->roles->findRole($id);
        if ($role === null) {
            throw new RoleNotFoundException('Role not found.');
        }
        if ((int) $role['is_super_admin'] === 1 && !$this->authorization->isSuperAdmin($actor)) {
            throw new RuntimeException('roles.validation.root_protected');
        }
        if ($this->roles->nameExists($name, $id)) {
            throw new RuntimeException('roles.validation.name_taken');
        }
        $permissions = $this->validatedPermissions($permissions);
        $changed = [];
        if ((string) $role['name'] !== $name) {
            $changed['name'] = $name;
        }
        if ($role['description'] !== $description) {
            $changed['description'] = $description;
        }
        $previousPermissions = $this->authorization->effectivePermissionsForRole($id);
        $permissions = $this->preserveNonDelegablePermissions($actor, $previousPermissions, $permissions);
        $this->assertActorRetainsOwnRoleEditPermission($actor, $id, $permissions);
        sort($previousPermissions);
        $added = array_values(array_diff($permissions, $previousPermissions));
        $removed = array_values(array_diff($previousPermissions, $permissions));
        $events = [];
        if ($changed !== []) {
            $events[] = new DomainEvent('system.roles.updated', 'system.roles', 'role', (string) $id, ['changes' => $changed]);
        }
        if ($added !== [] || $removed !== []) {
            $events[] = new DomainEvent('system.roles.permissions_changed', 'system.roles', 'role', (string) $id, ['added' => $added, 'removed' => $removed]);
        }
        if ($events === []) {
            return;
        }

        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $collector) use ($id, $name, $description, $permissions, $events): void {
            if ($this->roles->findRoleForUpdate($id) === null) {
                throw new RoleNotFoundException('Role not found.');
            }

            $this->roles->updateRole($id, $name, $description);
            $this->roles->replacePermissions($id, $permissions);
            foreach ($events as $event) {
                $collector->record($event);
            }
        });
        $this->authorization->invalidate();
    }

    /**
     * Soft-deletes only a non-system, non-root role in an audited transaction
     */
    public function delete(int $id): void
    {
        $actor = $this->authorizedActor('system.roles.delete');
        $role = $this->roles->findRole($id);
        if ($role === null) {
            throw new RoleNotFoundException('Role not found.');
        }
        if ((int) $role['is_system'] === 1 || (int) $role['is_super_admin'] === 1) {
            throw new RuntimeException('roles.validation.system_protected');
        }
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $role): void {
            if (!$this->roles->softDelete($id)) {
                throw new RuntimeException('Role soft delete failed.');
            }
            $events->record(new DomainEvent('system.roles.deleted', 'system.roles', 'role', (string) $id, ['code' => (string) $role['code'], 'name' => (string) $role['name']]));
        });
        $this->authorization->invalidate();
    }

    /**
     * Restores only a deleted, non-root role that is part of an audited transaction
     */
    public function restore(int $id): void
    {
        $actor = $this->authorizedActor('system.roles.restore');
        $role = $this->roles->findRoleForRestore($id);
        if ($role === null) {
            throw new RoleNotFoundException('Role not found.');
        }
        if ($role['deleted_at'] === null) {
            throw new RuntimeException('roles.validation.role_not_deleted');
        }
        if ((int) $role['is_system'] === 1 || (int) $role['is_super_admin'] === 1) {
            throw new RuntimeException('roles.validation.system_protected');
        }
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $role): void {
            if (!$this->roles->restoreRole($id)) {
                throw new RuntimeException('Role restore failed.');
            }
            $events->record(new DomainEvent('system.roles.restored', 'system.roles', 'role', (string) $id, ['code' => (string) $role['code'], 'name' => (string) $role['name']]));
        });
        $this->authorization->invalidate();
    }

    /**
     * Verifies the catalog and extends the selection based on permission dependency closure
     *
     * @param list<string> $permissions
     * @return list<string>
     */
    private function validatedPermissions(array $permissions): array
    {
        $permissions = array_values(array_unique($permissions));
        foreach ($permissions as $permission) {
            if ($this->catalog->definition($permission) === null) {
                throw new RuntimeException('roles.validation.permissions');
            }
        }

        return $this->dependencies->withPrerequisites($permissions);
    }

    /**
     * Provides the editor with only the permissions that the current actor can delegate
     *
     * @return list<array{code:string,name_key:string,module_code:string}>
     */
    public function delegablePermissionDetails(): array
    {
        $actor = $this->principals->currentUser();
        if ($actor === null || (!$this->authorization->can($actor, 'system.roles.create') && !$this->authorization->can($actor, 'system.roles.edit'))) {
            return [];
        }

        $permissions = $this->authorization->permissionDetails();
        $delegable = array_fill_keys($this->delegation->delegablePermissionCodes($actor, array_column($permissions, 'code')), true);

        return array_values(array_filter($permissions, static fn(array $permission): bool => isset($delegable[$permission['code']])));
    }

    /**
     * Requires a local actor with specific management permissions for role modification
     */
    private function authorizedActor(string $permission): AuthenticatedUser
    {
        $actor = $this->actors->requireLocalUser();
        if (!$this->authorization->can($actor, $permission)) {
            throw new RoleAuthorizationException('Permission denied.');
        }

        return $actor;
    }

    /**
     * Rejects the creation of a selection outside the scope of the actor's delegation
     *
     * @param list<string> $permissions
     */
    private function assertPermissionsDelegable(AuthenticatedUser $actor, array $permissions): void
    {
        if (!$this->delegation->canDelegatePermissions($actor, $permissions)) {
            throw new RuntimeException('roles.validation.permission_not_delegable');
        }
    }

    /**
     * Simulates effective actor permissions after changing their own role and protects the edit permission
     *
     * @param list<string> $permissions
     */
    private function assertActorRetainsOwnRoleEditPermission(AuthenticatedUser $actor, int $roleId, array $permissions): void
    {
        if ($this->authorization->isSuperAdmin($actor)) {
            return;
        }

        $effectivePermissions = $this->authorization->effectivePermissionsForUserWithRolePermissions(
            user: $actor,
            roleId: $roleId,
            rolePermissionCodes: $permissions,
        );
        if (!in_array('system.roles.edit', $effectivePermissions, true)) {
            throw new RuntimeException('roles.validation.cannot_remove_own_edit_permission');
        }
    }

    /**
     * Preserves existing, non-delegable permissions and rejects the addition of new ones
     *
     * @param list<string> $previousPermissions
     * @param list<string> $requestedPermissions
     * @return list<string>
     */
    private function preserveNonDelegablePermissions(AuthenticatedUser $actor, array $previousPermissions, array $requestedPermissions): array
    {
        if ($this->authorization->isSuperAdmin($actor)) {
            return $requestedPermissions;
        }

        $previous = array_fill_keys($previousPermissions, true);
        $candidatePermissions = array_values(array_unique([...$previousPermissions, ...$requestedPermissions]));
        $delegable = array_fill_keys($this->delegation->delegablePermissionCodes($actor, $candidatePermissions), true);
        $preserved = [];
        foreach ($previousPermissions as $permission) {
            if (!isset($delegable[$permission])) {
                $preserved[] = $permission;
            }
        }
        $preserved = $this->dependencies->withPrerequisites($preserved);
        foreach ($requestedPermissions as $permission) {
            if (!isset($previous[$permission]) && !isset($delegable[$permission])) {
                throw new RuntimeException('roles.validation.permission_not_delegable');
            }
        }

        $permissions = array_values(array_unique([...$requestedPermissions, ...$preserved]));
        sort($permissions);

        return $permissions;
    }
}
