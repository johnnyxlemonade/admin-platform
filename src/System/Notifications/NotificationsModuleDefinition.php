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

namespace Lemonade\Admin\System\Notifications;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Declares navigation and management of system notification permissions
 */
final readonly class NotificationsModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.notifications';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'notifications.module.name',
            icon: AdminIcon::Bell,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 65,
            routeSegment: 'notifications',
            navigationPermission: 'system.notifications.view',
            descriptionKey: 'notifications.module.description',
        );
    }

    /**
     * Declares permissions for editor management, lifecycle, and overview display
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Displays an overview of system notifications
            new PermissionDefinition(
                code: 'system.notifications.view',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.view',
            ),
            // Enables the publishing and modification of system notifications
            new PermissionDefinition(
                code: 'system.notifications.publish',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.publish',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
            // Enables the activation of inactive notifications
            new PermissionDefinition(
                code: 'system.notifications.activate',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.activate',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
            // Enables the deactivation of active notifications
            new PermissionDefinition(
                code: 'system.notifications.deactivate',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.deactivate',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
            // Allows moving notifications to the trash
            new PermissionDefinition(
                code: 'system.notifications.delete',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.delete',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
            // Allows for the restoration of notifications from the trash
            new PermissionDefinition(
                code: 'system.notifications.restore',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.restore',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
            // Allows restoring the notification display state for the recipient
            new PermissionDefinition(
                code: 'system.notifications.reset_display',
                moduleCode: $this->code(),
                nameKey: 'notifications.permissions.reset_display',
                delegation: PermissionDelegation::Normally,
                requires: ['system.notifications.view'],
            ),
        ];
    }

    /**
     * Declares publication events and lifecycle notifications
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('published', 'notifications.audit.events.published', AdminIcon::PlusLg),
            new AuditEventDefinition('updated', 'notifications.audit.events.updated', AdminIcon::PencilSquare),
            new AuditEventDefinition('activated', 'notifications.audit.events.activated', AdminIcon::CheckCircle),
            new AuditEventDefinition('deactivated', 'notifications.audit.events.deactivated', AdminIcon::PauseCircle),
            new AuditEventDefinition('deleted', 'notifications.audit.events.deleted', AdminIcon::Trash3),
            new AuditEventDefinition('restored', 'notifications.audit.events.restored', AdminIcon::ArrowCounterclockwise),
            new AuditEventDefinition('display_reset', 'notifications.audit.events.display_reset', AdminIcon::ArrowCounterclockwise),
        ];
    }
}
