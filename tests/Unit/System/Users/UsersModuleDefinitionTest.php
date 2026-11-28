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

namespace Lemonade\Admin\Tests\Unit\System\Users;

use Lemonade\Admin\Editor\Contract\EditorProviderInterface;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Module\Contract\AdminModuleFileCapabilitiesInterface;
use Lemonade\Admin\Presentation\AdminFilePresentation;
use Lemonade\Admin\System\Users\DataGrid\UsersDataGrid;
use Lemonade\Admin\System\Users\Editor\UsersEditor;
use Lemonade\Admin\System\Users\UsersModuleDefinition;
use PHPUnit\Framework\TestCase;

final class UsersModuleDefinitionTest extends TestCase
{
    public function testItProvidesSystemAdminMetadataWithoutLocalizedValues(): void
    {
        $definition = new UsersModuleDefinition();
        $metadata = $definition->adminMetadata();

        self::assertInstanceOf(AdminModuleDefinitionInterface::class, $definition);
        self::assertInstanceOf(AdminModuleFileCapabilitiesInterface::class, $definition);
        self::assertSame('system.users', $definition->code());
        self::assertSame('users.module.name', $metadata->nameKey());
        self::assertSame(AdminIcon::People, $metadata->icon());
        self::assertSame(AdminNavigationGroup::System, $metadata->navigationGroup());
        self::assertSame(45, $metadata->navigationOrder());
        self::assertSame('users', $metadata->routeSegment());
        self::assertSame('system.users.view', $metadata->navigationPermission());
        self::assertSame([
            'users.permissions.view',
            'users.permissions.create',
            'users.permissions.edit',
            'users.permissions.disable',
            'users.permissions.delete',
            'users.permissions.restore',
            'users.permissions.manage_roles',
            'users.permissions.manage_permissions',
            'users.permissions.mfa_reset',
        ], array_map(static fn(\Lemonade\Admin\Authorization\PermissionDefinition $permission): string => $permission->nameKey(), $definition->permissionDefinitions()));
        $dataGridInterfaces = class_implements(UsersDataGrid::class);
        $editorInterfaces = class_implements(UsersEditor::class);

        self::assertIsArray($dataGridInterfaces);
        self::assertIsArray($editorInterfaces);
        self::assertContains(\Lemonade\Admin\DataGrid\Contract\DataGridProviderInterface::class, $dataGridInterfaces);
        self::assertContains(EditorProviderInterface::class, $editorInterfaces);
        self::assertSame(AdminFilePresentation::Avatar, $definition->fileCapabilities()->thumbnail);
    }

    public function testItDeclaresPresentationsForAllEmittedUserEvents(): void
    {
        $definitions = (new UsersModuleDefinition())->auditEventDefinitions();

        self::assertSame([
            'created',
            'updated',
            'password_changed',
            'role_changed',
            'permissions_changed',
            'activated',
            'deactivated',
            'deleted',
            'restored',
        ], array_map(static fn(\Lemonade\Admin\Audit\AuditEventDefinition $definition): string => $definition->suffix, $definitions));
    }
}
