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

namespace Lemonade\Admin\System\Roles;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Defines the metadata for a role and management permissions, separate from user role assignment
 */
final readonly class RolesModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.roles';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'roles.module.name',
            icon: AdminIcon::ShieldLock,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 50,
            routeSegment: 'roles',
            navigationPermission: 'system.roles.view',
            descriptionKey: 'roles.module.description',
        );
    }

    /**
     * Declares views, create, edit, and delete permissions dependent on the view
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Enables the display of administrative role management
            new PermissionDefinition(
                code: 'system.roles.view',
                moduleCode: $this->code(),
                nameKey: 'roles.permissions.view',
            ),
            // Enables the creation of a new administrative role
            new PermissionDefinition(
                code: 'system.roles.create',
                moduleCode: $this->code(),
                nameKey: 'roles.permissions.create',
                delegation: PermissionDelegation::Normally,
                requires: ['system.roles.view'],
            ),
            // Allows modification of an existing administrative role
            new PermissionDefinition(
                code: 'system.roles.edit',
                moduleCode: $this->code(),
                nameKey: 'roles.permissions.edit',
                delegation: PermissionDelegation::Normally,
                requires: ['system.roles.view'],
            ),
            // Allows moving an administrative role to the trash
            new PermissionDefinition(
                code: 'system.roles.delete',
                moduleCode: $this->code(),
                nameKey: 'roles.permissions.delete',
                delegation: PermissionDelegation::Normally,
                requires: ['system.roles.view'],
            ),
            // Allows restoring an administrator role from the recycle bin
            new PermissionDefinition(
                code: 'system.roles.restore',
                moduleCode: $this->code(),
                nameKey: 'roles.permissions.restore',
                delegation: PermissionDelegation::Normally,
                requires: ['system.roles.view'],
            ),
        ];
    }

    /**
     * Declares presentation events for actual role mutations
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('created', 'roles.audit.events.created', AdminIcon::PersonAdd),
            new AuditEventDefinition('updated', 'roles.audit.events.updated', AdminIcon::PencilSquare),
            new AuditEventDefinition('permissions_changed', 'roles.audit.events.permissions_changed', AdminIcon::ShieldLock),
            new AuditEventDefinition('deleted', 'roles.audit.events.deleted', AdminIcon::Trash3),
            new AuditEventDefinition('restored', 'roles.audit.events.restored', AdminIcon::ArrowCounterclockwise),
        ];
    }
}
