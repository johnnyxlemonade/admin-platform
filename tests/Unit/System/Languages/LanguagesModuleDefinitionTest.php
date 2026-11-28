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

namespace Lemonade\Admin\Tests\Unit\System\Languages;

use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\System\Languages\LanguagesModuleDefinition;
use PHPUnit\Framework\TestCase;

final class LanguagesModuleDefinitionTest extends TestCase
{
    public function testItProvidesTheSystemLanguagesCapabilitiesWithoutDelete(): void
    {
        $definition = new LanguagesModuleDefinition();
        $metadata = $definition->adminMetadata();

        self::assertSame('system.languages', $definition->code());
        self::assertSame('languages', $metadata->routeSegment());
        self::assertSame(AdminNavigationGroup::System, $metadata->navigationGroup());
        self::assertSame(55, $metadata->navigationOrder());
        self::assertSame(AdminIcon::Sliders, $metadata->icon());
        self::assertSame([
            'system.languages.view',
            'system.languages.create',
            'system.languages.edit',
            'system.languages.enable',
            'system.languages.disable',
            'system.languages.set_default',
        ], array_map(static fn(\Lemonade\Admin\Authorization\PermissionDefinition $permission): string => $permission->code(), $definition->permissionDefinitions()));
    }

    public function testItDeclaresPresentationsForAllEmittedLanguageEvents(): void
    {
        $definitions = (new LanguagesModuleDefinition())->auditEventDefinitions();

        self::assertSame([
            'created',
            'updated',
            'enabled',
            'disabled',
            'default_changed',
        ], array_map(static fn(\Lemonade\Admin\Audit\AuditEventDefinition $definition): string => $definition->suffix, $definitions));
    }
}
