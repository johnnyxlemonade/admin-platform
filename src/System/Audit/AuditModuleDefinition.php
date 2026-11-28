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

namespace Lemonade\Admin\System\Audit;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Deklaruje metadata, navigaci a pravo pro cteni systemoveho auditu
 */
final readonly class AuditModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.audit';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'audit.module.name',
            icon: AdminIcon::JournalText,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 100,
            routeSegment: 'audit',
            navigationPermission: 'system.audit.view',
            superAdminOnly: false,
            descriptionKey: 'audit.module.description',
        );
    }

    /**
     * Deklaruje pravo vyhradni pro zobrazeni auditni historie
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Umoznuje zobrazit historii systemovych auditu pouze super administratorum
            new PermissionDefinition(
                code: 'system.audit.view',
                moduleCode: $this->code(),
                nameKey: 'audit.permissions.view',
                delegation: PermissionDelegation::SuperAdminOnly,
            ),
        ];
    }

    /**
     * Read-only modul auditu neemituje vlastni udalosti
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [];
    }
}
