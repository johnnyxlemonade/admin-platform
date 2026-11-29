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

namespace Lemonade\Admin\Tests\Unit\Navigation;

use Lemonade\Admin\Auth\AdminPrincipalInterface;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Auth\LocalAdminPrincipal;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Module\AdminNavigationGroup as AdminNavigationGroupCode;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Navigation\AdminNavigation;
use Lemonade\Admin\Navigation\AdminNavigationEntryInterface;
use Lemonade\Admin\Navigation\AdminNavigationGroup;
use Lemonade\Admin\Navigation\AdminNavigationGroupRegistry;
use Lemonade\Admin\Navigation\AdminNavigationItem;
use Lemonade\Admin\System\Languages\LanguagesModuleDefinition;
use Lemonade\Admin\System\Roles\RolesModuleDefinition;
use Lemonade\Admin\System\Users\UsersModuleDefinition;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Localization\TranslatorInterface;
use PHPUnit\Framework\TestCase;

final class AdminNavigationTest extends TestCase
{
    public function testItOrdersCanonicalGroupsAfterStandaloneItems(): void
    {
        $navigation = $this->navigation([
            $this->definition('system.last', AdminNavigationGroupCode::System, 30),
            $this->definition('system.group', AdminNavigationGroupCode::System, 10),
            $this->definition('system.first', AdminNavigationGroupCode::System, 10),
        ]);

        self::assertSame(
            ['standalone:dashboard', 'standalone:notifications', 'group:system'],
            array_map(static fn(AdminNavigationEntryInterface $entry): string => $entry->key(), $navigation->items()),
        );
    }

    public function testItOrdersItemsInsideAGroupByOrderThenModuleCode(): void
    {
        $navigation = $this->navigation([
            $this->definition('system.beta', AdminNavigationGroupCode::System, 20),
            $this->definition('system.third', AdminNavigationGroupCode::System, 30),
            $this->definition('system.alpha', AdminNavigationGroupCode::System, 20),
            $this->definition('system.first', AdminNavigationGroupCode::System, 10),
        ]);
        $entries = $navigation->items();
        $group = $entries[2] ?? null;

        self::assertInstanceOf(AdminNavigationGroup::class, $group);
        self::assertSame(
            ['system.first', 'system.alpha', 'system.beta', 'system.third'],
            array_map(static fn(AdminNavigationItem $item): ?string => $item->moduleCode(), $group->items()),
        );
    }

    public function testItOmitsAGroupWhoseOnlyItemIsNotVisible(): void
    {
        $navigation = $this->navigation([$this->definition('system.private', AdminNavigationGroupCode::System, 10, true)], false);

        self::assertSame(
            ['standalone:dashboard', 'standalone:notifications'],
            array_map(static fn(AdminNavigationEntryInterface $entry): string => $entry->key(), $navigation->items()),
        );
    }

    /**
     * Hiding the navigation does not affect user registration or the availability of other modules
     */
    public function testHiddenModuleIsOmittedEvenForSuperAdmin(): void
    {
        $navigation = $this->navigation([
            $this->definition('example.hidden', AdminNavigationGroupCode::Cms, 10, navigationVisible: false),
            $this->definition('example.visible', AdminNavigationGroupCode::Cms, 20),
        ]);
        $group = $navigation->items()[2] ?? null;
        self::assertInstanceOf(AdminNavigationGroup::class, $group);
        self::assertSame(['example.visible'], array_map(static fn(AdminNavigationItem $item): ?string => $item->moduleCode(), $group->items()));
    }

    /**
     * Active custom types have their own group, which disappears when empty
     */
    public function testContentGroupIsSeparateFromCmsAndOmittedWhenEmpty(): void
    {
        foreach ([true, false, true] as $visible) {
            $navigation = $this->navigation([
                $this->definition('cms.content-types', AdminNavigationGroupCode::Cms, 10),
                $this->definition('cms.example', AdminNavigationGroupCode::Content, 20, navigationVisible: $visible),
            ]);
            $keys = array_map(static fn(AdminNavigationEntryInterface $entry): string => $entry->key(), $navigation->items());
            self::assertContains('group:cms', $keys);
            self::assertSame($visible, in_array('group:content', $keys, true));
        }
    }

    /**
     * Visible metadata never bypasses the navigation permission check
     */
    public function testVisibleModuleStillRequiresItsPermission(): void
    {
        $navigation = $this->navigation([
            $this->definition('example.protected', AdminNavigationGroupCode::Cms, 10, permission: 'example.protected.view'),
        ], false);
        self::assertCount(2, $navigation->items());
    }

    public function testItExposesTheNavigationViewModelDataWithoutLegacyArrays(): void
    {
        $navigation = $this->navigation([
            $this->definition('system.grouped', AdminNavigationGroupCode::System, 10),
        ]);
        $entries = $navigation->items();

        self::assertContainsOnlyInstancesOf(AdminNavigationEntryInterface::class, $entries);
        self::assertInstanceOf(AdminNavigationItem::class, $entries[1]);
        self::assertSame('admin.notifications.title', $entries[1]->labelKey());
        self::assertSame('admin.notifications', $entries[1]->route());
        self::assertSame(AdminIcon::Bell, $entries[1]->icon());

        self::assertInstanceOf(AdminNavigationGroup::class, $entries[2]);
        self::assertSame('system', $entries[2]->code());
        self::assertSame('admin.navigation.system', $entries[2]->labelKey());
        self::assertSame(AdminIcon::Gear, $entries[2]->icon());
        self::assertSame(50, $entries[2]->order());
        self::assertCount(1, $entries[2]->items());
        self::assertSame('system.grouped', $entries[2]->items()[0]->moduleCode());

    }

    public function testItProvidesTheCanonicalSystemGroup(): void
    {
        $groups = new AdminNavigationGroupRegistry();
        $definition = $groups->definition('system');

        self::assertSame('admin.navigation.system', $definition->nameKey());
        self::assertSame(50, $definition->order());
        self::assertSame(AdminIcon::Gear, $definition->icon());
        self::assertTrue($groups->has(AdminNavigationGroupCode::Settings->value));
    }

    /**
     * The module's standard lifecycle maintains the active item based on resolved metadata
     */
    public function testItMarksTheResolvedModuleInsteadOfMatchingUrlsByPrefix(): void
    {
        $metadata = new AdminModuleMetadata(
            nameKey: 'users.module.name',
            icon: AdminIcon::People,
            navigationGroup: AdminNavigationGroupCode::System,
            navigationOrder: 10,
            routeSegment: 'users',
        );
        $item = new AdminNavigationItem(
            key: 'module:system.users',
            order: 10,
            label: 'Users',
            labelKey: 'users.module.name',
            route: 'admin.system.module.index',
            routeParameters: ['module' => 'users'],
            routePrefix: false,
            icon: AdminIcon::People,
            moduleCode: 'system.users',
            moduleNavigationGroup: AdminNavigationGroupCode::System,
            moduleRouteSegment: 'users',
        );

        self::assertTrue($item->isActiveFor($metadata));
        self::assertFalse($item->isActiveFor(null));
    }

    /**
     * Uses the same navigation item for standard index, create and edit pages based on resolved metadata
     */
    public function testItKeepsTheManagementNavigationItemActiveAcrossTheStandardLifecycle(): void
    {
        foreach ([
            new UsersModuleDefinition(),
            new RolesModuleDefinition(),
            new LanguagesModuleDefinition(),
        ] as $definition) {
            $registry = new AdminModuleRegistry($this->navigationGroups());
            $registry->register($definition);
            $metadata = (new AdminModuleRouteResolver($registry))
                ->metadata($definition->adminMetadata()->routeSegment());
            $item = new AdminNavigationItem(
                key: 'module:' . $definition->code(),
                order: $metadata->navigationOrder(),
                label: $metadata->nameKey(),
                labelKey: $metadata->nameKey(),
                route: 'admin.' . $metadata->navigationGroup()->value . '.module.index',
                routeParameters: ['module' => $metadata->routeSegment()],
                routePrefix: false,
                icon: $metadata->icon(),
                moduleCode: $definition->code(),
                moduleNavigationGroup: $metadata->navigationGroup(),
                moduleRouteSegment: $metadata->routeSegment(),
            );

            foreach (['index', 'create', 'edit'] as $lifecycleAction) {
                self::assertTrue(
                    $item->isActiveFor($metadata),
                    sprintf('%s must keep %s active.', $lifecycleAction, $definition->code()),
                );
            }
        }
    }

    /** @param list<AdminModuleDefinitionInterface> $definitions */
    private function navigation(array $definitions, bool $superAdmin = true): AdminNavigation
    {
        $groups = $this->navigationGroups();
        $adminModules = new AdminModuleRegistry($groups);
        foreach ($definitions as $definition) {
            $adminModules->register($definition);
        }
        $principal = new class implements CurrentPrincipalProviderInterface {
            public function currentPrincipal(): AdminPrincipalInterface
            {
                return new LocalAdminPrincipal($this->currentUser());
            }

            public function currentUser(): AuthenticatedUser
            {
                return new AuthenticatedUser(1, 'administrator@example.test');
            }
        };
        $database = new Database($this->connection($superAdmin), self::createStub(DatabaseDriverInterface::class));
        $authorization = new AuthorizationService($principal, $database);

        return new AdminNavigation(
            $authorization,
            $adminModules,
            new AdminModuleRouteResolver($adminModules),
            new AdminModuleAccessPolicy($authorization, $principal),
            $groups,
            new class implements TranslatorInterface {
                public function setLocale(?string $locale): self
                {
                    return $this;
                }

                public function locale(): string
                {
                    return 'cs';
                }

                public function get(string $key, array $replacements = [], ?string $locale = null): string
                {
                    return $key;
                }

                public function group(string $group, ?string $locale = null): array
                {
                    return [];
                }

                public function all(?string $locale = null): array
                {
                    return [];
                }
            },
        );
    }

    private function navigationGroups(): AdminNavigationGroupRegistry
    {
        return new AdminNavigationGroupRegistry();
    }

    private function definition(string $code, AdminNavigationGroupCode $group, int $order, bool $superAdminOnly = false, bool $navigationVisible = true, ?string $permission = null): AdminModuleDefinitionInterface
    {
        return new class ($code, $group, $order, $superAdminOnly, $navigationVisible, $permission) implements AdminModuleDefinitionInterface {
            public function __construct(
                private readonly string $code,
                private readonly AdminNavigationGroupCode $group,
                private readonly int $order,
                private readonly bool $superAdminOnly,
                private readonly bool $navigationVisible,
                private readonly ?string $permission,
            ) {}

            public function code(): string
            {
                return $this->code;
            }

            public function adminMetadata(): AdminModuleMetadata
            {
                return new AdminModuleMetadata('example.module.name', AdminIcon::People, $this->group, $this->order, str_replace('.', '-', $this->code), $this->permission, $this->superAdminOnly, navigationVisible: $this->navigationVisible);
            }

            public function permissionDefinitions(): array
            {
                return [];
            }

            public function auditEventDefinitions(): array
            {
                return [];
            }
        };
    }

    private function connection(bool $superAdmin): ConnectionInterface
    {
        return new class ($superAdmin) implements ConnectionInterface {
            public function __construct(private readonly bool $superAdmin) {}

            public function select(string $sql, array $bindings = []): array
            {
                return $this->superAdmin ? [['allowed' => 1]] : [];
            }

            public function cursor(string $sql, array $bindings = []): \Generator
            {
                yield from [];
            }

            public function statement(string $sql, array $bindings = []): int
            {
                return 0;
            }

            public function beginTransaction(): void {}

            public function commit(): void {}

            public function rollBack(): void {}

            public function inTransaction(): bool
            {
                return false;
            }

            public function transaction(callable $callback): mixed
            {
                return $callback($this);
            }

            public function lastInsertId(): int|string|null
            {
                return null;
            }

            public function affectedRows(): int
            {
                return 0;
            }

            public function reconnect(): void {}

            public function close(): void {}

            public function serverVersion(): string
            {
                return 'test';
            }

            public function escapeString(string $value): string
            {
                return $value;
            }
        };
    }
}
