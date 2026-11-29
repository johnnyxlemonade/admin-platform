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

namespace Lemonade\Admin\Tests\Unit\Module;

use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\System\Audit\AuditModuleDefinition;
use Lemonade\Admin\System\Languages\LanguagesModuleDefinition;
use Lemonade\Admin\System\Media\MediaModuleDefinition;
use Lemonade\Admin\System\Modules\ModulesModuleDefinition;
use Lemonade\Admin\System\Notifications\NotificationsModuleDefinition;
use Lemonade\Admin\System\Roles\RolesModuleDefinition;
use Lemonade\Admin\System\Translations\TranslationsModuleDefinition;
use Lemonade\Admin\System\Users\UsersModuleDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the canonical navigation groups within the system Admin module
 */
final class AdminNavigationGroupMetadataTest extends TestCase
{
    /**
     * System definitions use the enum key for the System group
     */
    public function testSystemModuleDefinitionsUseTheSystemNavigationGroupEnum(): void
    {
        foreach ($this->definitions() as $definition) {
            self::assertSame(AdminNavigationGroup::System, $definition->adminMetadata()->navigationGroup());
        }
    }

    /**
     * @return list<AdminModuleDefinitionInterface>
     */
    private function definitions(): array
    {
        return [
            new UsersModuleDefinition(),
            new RolesModuleDefinition(),
            new LanguagesModuleDefinition(),
            new MediaModuleDefinition(),
            new NotificationsModuleDefinition(),
            new ModulesModuleDefinition(),
            new TranslationsModuleDefinition(),
            new AuditModuleDefinition(),
        ];
    }
}
