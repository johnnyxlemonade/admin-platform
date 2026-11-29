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

namespace Lemonade\Admin\System\Media;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Defines the central management catalog for shared system_file records
 */
final readonly class MediaModuleDefinition implements AdminModuleDefinitionInterface
{
    public function code(): string
    {
        return 'system.media';
    }

    public function adminMetadata(): AdminModuleMetadata
    {
        return new AdminModuleMetadata(nameKey: 'media.module.name', icon: AdminIcon::Grid1x2, navigationGroup: AdminNavigationGroup::System, navigationOrder: 35, routeSegment: 'media', navigationPermission: 'system.media.view', descriptionKey: 'media.module.description');
    }

    /**
     * Declares permissions for reading the catalog and editing file presentation metadata
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array
    {
        return [
            new PermissionDefinition(code: 'system.media.view', moduleCode: $this->code(), nameKey: 'media.permissions.view'),
            new PermissionDefinition(
                code: 'system.media.edit',
                moduleCode: $this->code(),
                nameKey: 'media.permissions.edit',
                requires: ['system.media.view'],
            ),
        ];
    }

    /**
     * Shared file events belong to the actual file owner, not the Media catalog
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array
    {
        return [];
    }
}
