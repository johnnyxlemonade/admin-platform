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

namespace Lemonade\Admin\System\Users;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Module\Contract\AdminModuleFileCapabilitiesInterface;
use Lemonade\Admin\Presentation\AdminFileCapabilities;
use Lemonade\Admin\Presentation\AdminFilePresentation;

/**
 * Declares metadata and separate user management, role assignment, and override permissions
 */
final readonly class UsersModuleDefinition implements AdminModuleDefinitionInterface, AdminModuleFileCapabilitiesInterface
{
    public function code(): string
    {
        return 'system.users';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'users.module.name',
            icon: AdminIcon::People,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 45,
            routeSegment: 'users',
            navigationPermission: 'system.users.view',
            descriptionKey: 'users.module.description',
        );
    }

    /**
     * Returns the file capability for the Users module
     */
    public function fileCapabilities(): AdminFileCapabilities
    {
        return new AdminFileCapabilities(thumbnail: AdminFilePresentation::Avatar);
    }

    /**
     * Declares the `Users` capability, where `manage_roles` controls assignment and `manage_permissions` overrides
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Enables the display of administrative user management
            new PermissionDefinition(
                code: 'system.users.view',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.view',
            ),
            // Allows the creation of a new administrator user
            new PermissionDefinition(
                code: 'system.users.create',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.create',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Allows modification of an existing administrator user
            new PermissionDefinition(
                code: 'system.users.edit',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.edit',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Enables the deactivation of an active administrative user
            new PermissionDefinition(
                code: 'system.users.disable',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.disable',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Allows moving an administrator user to the trash
            new PermissionDefinition(
                code: 'system.users.delete',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.delete',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Allows restoring an administrator user from the trash
            new PermissionDefinition(
                code: 'system.users.restore',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.restore',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Allows the administrator to modify the assigned administrative roles for a user
            new PermissionDefinition(
                code: 'system.users.manage_roles',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.manage_roles',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            // Allows modification of individual user permission overrides
            new PermissionDefinition(
                code: 'system.users.manage_permissions',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.manage_permissions',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
            new PermissionDefinition(
                code: 'system.users.mfa_reset',
                moduleCode: $this->code(),
                nameKey: 'users.permissions.mfa_reset',
                delegation: PermissionDelegation::Normally,
                requires: ['system.users.view'],
            ),
        ];
    }

    /**
     * Declares presentation events for actual user mutations
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('created', 'users.audit.events.created', AdminIcon::PersonAdd),
            new AuditEventDefinition('updated', 'users.audit.events.updated', AdminIcon::PencilSquare),
            new AuditEventDefinition('password_changed', 'users.audit.events.password_changed', AdminIcon::Key),
            new AuditEventDefinition('role_changed', 'users.audit.events.role_changed', AdminIcon::PersonGear),
            new AuditEventDefinition('permissions_changed', 'users.audit.events.permissions_changed', AdminIcon::ShieldLock),
            new AuditEventDefinition('activated', 'users.audit.events.activated', AdminIcon::CheckCircle),
            new AuditEventDefinition('deactivated', 'users.audit.events.deactivated', AdminIcon::PauseCircle),
            new AuditEventDefinition('deleted', 'users.audit.events.deleted', AdminIcon::Trash3),
            new AuditEventDefinition('restored', 'users.audit.events.restored', AdminIcon::ArrowCounterclockwise),
        ];
    }
}
