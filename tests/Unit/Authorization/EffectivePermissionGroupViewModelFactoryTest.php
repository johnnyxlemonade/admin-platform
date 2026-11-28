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

namespace Lemonade\Admin\Tests\Unit\Authorization;

use Lemonade\Admin\Authorization\EffectivePermissionGroupViewModelFactory;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Navigation\AdminNavigationGroupRegistry;
use Lemonade\Admin\System\Languages\LanguagesModuleDefinition;
use Lemonade\Admin\System\Users\UsersModuleDefinition;
use Lemonade\Framework\Localization\TranslatorInterface;
use PHPUnit\Framework\TestCase;

final class EffectivePermissionGroupViewModelFactoryTest extends TestCase
{
    public function testItGroupsPermissionsByModuleAndUsesRegisteredModuleMetadataForTheLabel(): void
    {
        $modules = $this->usersModules();
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnCallback(static function (string $key, array $replacements = [], ?string $locale = null): string {
            unset($replacements, $locale);

            return match ($key) {
                'users.module.name' => 'Uživatelé',
                'users.module.description' => 'Spravujte uživatelské účty a přístupy do administrace.',
                'users.permissions.edit' => 'Editovat uživatele',
                'users.permissions.view' => 'Zobrazit uživatele',
                default => $key,
            };
        });
        $factory = new EffectivePermissionGroupViewModelFactory($modules, $this->usersCatalog(), $translator);

        self::assertSame([
            [
                'moduleCode' => 'system.users',
                'section' => 'system',
                'label' => 'Uživatelé',
                'labelKey' => 'users.module.name',
                'description' => 'Spravujte uživatelské účty a přístupy do administrace.',
                'descriptionKey' => 'users.module.description',
                'icon' => 'bi bi-people',
                'permissions' => [
                    ['code' => 'system.users.edit', 'label' => 'Editovat uživatele', 'labelKey' => 'users.permissions.edit', 'requires' => ['system.users.view']],
                    ['code' => 'system.users.view', 'label' => 'Zobrazit uživatele', 'labelKey' => 'users.permissions.view', 'requires' => []],
                ],
            ],
        ], $factory->create([
            ['code' => 'system.users.edit', 'name_key' => 'users.permissions.edit', 'module_code' => 'system.users'],
            ['code' => 'system.users.view', 'name_key' => 'users.permissions.view', 'module_code' => 'system.users'],
        ]));
    }

    public function testItHandlesAnEmptyEffectivePermissionSet(): void
    {
        $factory = new EffectivePermissionGroupViewModelFactory($this->emptyModules(), new PermissionCatalogRegistry(), self::createStub(TranslatorInterface::class));

        self::assertSame([], $factory->create([]));
    }

    public function testItOmitsPermissionsMissingFromTheRuntimeCatalog(): void
    {
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnArgument(0);
        $factory = new EffectivePermissionGroupViewModelFactory($this->emptyModules(), new PermissionCatalogRegistry(), $translator);

        self::assertSame([], $factory->create([
            ['code' => 'system.legacy.view', 'name_key' => 'legacy.permissions.view', 'module_code' => 'system.legacy'],
        ]));
    }

    public function testItUsesTheSamePermissionKeyForCzechAndEnglishLabels(): void
    {
        $permissions = [['code' => 'system.users.view', 'name_key' => 'users.permissions.view', 'module_code' => 'system.users']];

        $czech = self::createStub(TranslatorInterface::class);
        $czech->method('get')->willReturnCallback(static fn(string $key): string => $key === 'users.permissions.view' ? 'Zobrazit uživatele' : 'Uživatelé');
        $english = self::createStub(TranslatorInterface::class);
        $english->method('get')->willReturnCallback(static fn(string $key): string => $key === 'users.permissions.view' ? 'View users' : 'Users');

        $modules = $this->usersModules();

        self::assertSame('Zobrazit uživatele', (new EffectivePermissionGroupViewModelFactory($modules, $this->usersCatalog(), $czech))->create($permissions)[0]['permissions'][0]['label']);
        self::assertSame('View users', (new EffectivePermissionGroupViewModelFactory($modules, $this->usersCatalog(), $english))->create($permissions)[0]['permissions'][0]['label']);
    }

    public function testItDoesNotInventADescriptionWhenModuleMetadataDoesNotDeclareOne(): void
    {
        $modules = $this->emptyModules();
        $modules->register(new class implements AdminModuleDefinitionInterface {
            public function code(): string
            {
                return 'system.example';
            }

            public function adminMetadata(): AdminModuleMetadata
            {
                return new AdminModuleMetadata('example.module.name', AdminIcon::People, AdminNavigationGroup::System, 10, 'example');
            }

            /**
             * @return list<PermissionDefinition>
             */
            public function permissionDefinitions(): array
            {
                return [];
            }

            public function auditEventDefinitions(): array
            {
                return [];
            }
        });
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnArgument(0);
        $catalog = new PermissionCatalogRegistry();
        $catalog->register(new PermissionDefinition('system.example.view', 'system.example', 'example.permissions.view'));
        $factory = new EffectivePermissionGroupViewModelFactory($modules, $catalog, $translator);

        $group = $factory->create([
            ['code' => 'system.example.view', 'name_key' => 'example.permissions.view', 'module_code' => 'system.example'],
        ])[0];

        self::assertNull($group['description']);
        self::assertNull($group['descriptionKey']);
    }

    public function testItUsesRegisteredModuleOrderAndIconsForPermissionGroups(): void
    {
        $modules = $this->emptyModules();
        $modules->register(new UsersModuleDefinition());
        $modules->register(new LanguagesModuleDefinition());
        $translator = self::createStub(TranslatorInterface::class);
        $translator->method('get')->willReturnArgument(0);

        $groups = (new EffectivePermissionGroupViewModelFactory($modules, $this->usersAndLanguagesCatalog(), $translator))->create([
            ['code' => 'system.users.view', 'name_key' => 'users.permissions.view', 'module_code' => 'system.users'],
            ['code' => 'system.languages.view', 'name_key' => 'languages.permissions.view', 'module_code' => 'system.languages'],
        ]);

        self::assertSame(['system.users', 'system.languages'], array_column($groups, 'moduleCode'));
    }

    private function usersModules(): AdminModuleRegistry
    {
        $modules = $this->emptyModules();
        $modules->register(new UsersModuleDefinition());

        return $modules;
    }

    private function usersCatalog(): PermissionCatalogRegistry
    {
        $catalog = new PermissionCatalogRegistry();
        $catalog->register(...(new UsersModuleDefinition())->permissionDefinitions());

        return $catalog;
    }

    private function usersAndLanguagesCatalog(): PermissionCatalogRegistry
    {
        $catalog = $this->usersCatalog();
        $catalog->register(...(new LanguagesModuleDefinition())->permissionDefinitions());

        return $catalog;
    }

    private function emptyModules(): AdminModuleRegistry
    {
        return new AdminModuleRegistry(new AdminNavigationGroupRegistry());
    }
}
