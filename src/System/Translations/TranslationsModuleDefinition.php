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

namespace Lemonade\Admin\System\Translations;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Authorization\PermissionDelegation;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Declares navigation metadata and permissions for managing runtime translations
 */
final readonly class TranslationsModuleDefinition implements AdminModuleDefinitionInterface
{
    /**
     * Returns the canonical module code
     */
    public function code(): string
    {
        return 'system.translations';
    }

    /**
     * Adds the module to the System group with the stable translations segment
     */
    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(
            nameKey: 'translations.module.name',
            icon: AdminIcon::JournalText,
            navigationGroup: AdminNavigationGroup::System,
            navigationOrder: 60,
            routeSegment: 'translations',
            navigationPermission: 'system.translations.view',
            descriptionKey: 'translations.module.description',
        );
    }

    /**
     * Declares the reading and modification of explicit override values
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            // Enables runtime translation management display
            new PermissionDefinition(
                code: 'system.translations.view',
                moduleCode: $this->code(),
                nameKey: 'translations.permissions.view',
            ),
            // Allows modification of the value of an existing translation
            new PermissionDefinition(
                code: 'system.translations.edit',
                moduleCode: $this->code(),
                nameKey: 'translations.permissions.edit',
                delegation: PermissionDelegation::Normally,
                requires: ['system.translations.view'],
            ),
        ];
    }

    /**
     * Declares runtime override translation change events
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [
            new AuditEventDefinition('override_created', 'translations.audit.events.created', AdminIcon::PlusLg),
            new AuditEventDefinition('override_updated', 'translations.audit.events.updated', AdminIcon::PencilSquare),
            new AuditEventDefinition('override_removed', 'translations.audit.events.removed', AdminIcon::ArrowCounterclockwise),
        ];
    }
}
