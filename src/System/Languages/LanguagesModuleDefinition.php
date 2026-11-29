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

namespace Lemonade\Admin\System\Languages;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Declares metadata, navigation, and separate system language administration permissions
 */
final readonly class LanguagesModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.languages';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'languages.module.name',
            icon: AdminIcon::Sliders,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 55,
            routeSegment: 'languages',
            navigationPermission: 'system.languages.view',
            descriptionKey: 'languages.module.description',
        );
    }

    /**
     * Declares permissions for reading, editing, and independent state actions
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Enables the display of system language administration
            new PermissionDefinition(
                code: 'system.languages.view',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.view',
            ),
            // Enables the creation of a new system language
            new PermissionDefinition(
                code: 'system.languages.create',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.create',
                delegation: PermissionDelegation::Normally,
                requires: ['system.languages.view'],
            ),
            // Allows modification of the metadata for an existing system language
            new PermissionDefinition(
                code: 'system.languages.edit',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.edit',
                delegation: PermissionDelegation::Normally,
                requires: ['system.languages.view'],
            ),
            // Enables system language activation
            new PermissionDefinition(
                code: 'system.languages.enable',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.enable',
                delegation: PermissionDelegation::Normally,
                requires: ['system.languages.view'],
            ),
            // Enables disabling the system language outside of the currently active default language
            new PermissionDefinition(
                code: 'system.languages.disable',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.disable',
                delegation: PermissionDelegation::Normally,
                requires: ['system.languages.view'],
            ),
            // Allows setting the active language as the default
            new PermissionDefinition(
                code: 'system.languages.set_default',
                moduleCode: $this->code(),
                nameKey: 'languages.permissions.set_default',
                delegation: PermissionDelegation::Normally,
                requires: ['system.languages.view'],
            ),
        ];
    }

    /**
     * Declares presentation events for actual system language mutations
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('created', 'languages.audit.events.created', AdminIcon::PlusLg),
            new AuditEventDefinition('updated', 'languages.audit.events.updated', AdminIcon::PencilSquare),
            new AuditEventDefinition('enabled', 'languages.audit.events.enabled', AdminIcon::CheckCircle),
            new AuditEventDefinition('disabled', 'languages.audit.events.disabled', AdminIcon::PauseCircle),
            new AuditEventDefinition('default_changed', 'languages.audit.events.default_changed', AdminIcon::Check2),
        ];
    }
}
