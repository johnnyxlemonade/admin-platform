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

namespace Lemonade\Admin\System\Modules;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Declares navigation and management of permissions for shared module runtime
 */
final readonly class ModulesModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.modules';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'modules.module.name',
            icon: AdminIcon::Boxes,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 70,
            routeSegment: 'modules',
            navigationPermission: 'system.modules.view',
            superAdminOnly: false,
            descriptionKey: 'modules.module.description',
        );
    }

    /**
     * Declares the right to view the Composer overview
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            new PermissionDefinition(
                code: 'system.modules.view',
                moduleCode: $this->code(),
                nameKey: 'modules.permissions.view',
                delegation: PermissionDelegation::SuperAdminOnly,
            ),
        ];
    }

    /**
     * Read-only prehled neemituje vlastni auditni udalosti
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [];
    }
}
