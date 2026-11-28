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

namespace Lemonade\Admin\Tests\Unit\Routing;

use InvalidArgumentException;
use Lemonade\Admin\Auth\Routing\AdminAuthRouteRegistrar;
use Lemonade\Admin\Dashboard\Routing\DashboardRouteRegistrar;
use Lemonade\Admin\Editor\Lock\EditorLockRouteRegistrar;
use Lemonade\Admin\Editor\Routing\EditorModalRouteRegistrar;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminNavigationGroup;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;
use Lemonade\Admin\Navigation\AdminNavigationGroupRegistry;
use Lemonade\Admin\Notification\Routing\NotificationRouteRegistrar;
use Lemonade\Admin\Routing\AdminModuleRouteRegistrar;
use Lemonade\Admin\Routing\AdminRoutePrefixRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Routing\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdminRoutingConfigurationTest extends TestCase
{
    /**
     * Pouziva vychozi cestu pro routy administrace
     */
    public function testDefaultPathIsUsedForAdminRoutes(): void
    {
        $configuration = new AdminRoutingConfiguration();

        self::assertSame('/admin/login', $configuration->path('login'));
        self::assertTrue($configuration->contains('/admin/login'));
        self::assertFalse($configuration->contains('/administrator'));
    }

    #[DataProvider('basePaths')]
    public function testItPrefixesAdminRoutesWithoutChangingTheirLogicalNames(string $basePath): void
    {
        $router = new Router();
        $registry = new AdminRouteRegistrarRegistry();
        $registry->register(new AdminAuthRouteRegistrar());
        $registry->register(new AdminRouteRegistrar());
        $registry->register(new DashboardRouteRegistrar());
        $registry->register(new EditorLockRouteRegistrar());
        $registry->register(new EditorModalRouteRegistrar());
        $registry->register(new AdminModuleRouteRegistrar($this->modules()));
        $registry->register(new NotificationRouteRegistrar());

        (new AdminRoutePrefixRegistrar(new AdminRoutingConfiguration($basePath), $registry))->registerRoutes($router);

        self::assertSame($basePath, $router->url('admin.dashboard'));
        self::assertSame($basePath . '/system/users', $router->url('admin.system.module.index', ['module' => 'users']));
        self::assertSame($basePath . '/system/users/create', $router->url('admin.system.module.create', ['module' => 'users']));
        self::assertSame($basePath . '/system/users/edit/42', $router->url('admin.system.module.edit', ['module' => 'users', 'id' => 42]));
        self::assertSame($basePath . '/system/roles', $router->url('admin.system.module.index', ['module' => 'roles']));
        self::assertSame($basePath . '/system/roles/create', $router->url('admin.system.module.create', ['module' => 'roles']));
        self::assertSame($basePath . '/system/roles/edit/42', $router->url('admin.system.module.edit', ['module' => 'roles', 'id' => 42]));
        self::assertSame($basePath . '/system/languages', $router->url('admin.system.module.index', ['module' => 'languages']));
        self::assertSame($basePath . '/system/languages/create', $router->url('admin.system.module.create', ['module' => 'languages']));
        self::assertSame($basePath . '/system/languages/edit/42', $router->url('admin.system.module.edit', ['module' => 'languages', 'id' => 42]));
        self::assertSame($basePath . '/cms/news', $router->url('admin.cms.module.index', ['module' => 'news']));
        self::assertSame($basePath . '/cms/news/create', $router->url('admin.cms.module.create', ['module' => 'news']));
        self::assertSame($basePath . '/cms/news/edit/42', $router->url('admin.cms.module.edit', ['module' => 'news', 'id' => 42]));
        self::assertSame($basePath . '/cms/news/ajax/42', $router->url('admin.cms.module.ajax.entity', ['module' => 'news', 'id' => 42]));
        self::assertSame($basePath . '/settings/example', $router->url('admin.settings.module.index', ['module' => 'example']));
        self::assertSame([], $router->allowedMethodsForPath($basePath . '/content/news'));
        self::assertSame([], $router->allowedMethodsForPath($basePath . '/news'));
        self::assertSame([], $router->allowedMethodsForPath($basePath . '/foo/news'));
        self::assertSame($basePath . '/api/datagrid/users', $router->url('admin.api.datagrid.index', ['module' => 'users']));
        self::assertSame($basePath . '/api/modal/languages/create', $router->url('admin.api.modal.create', ['module' => 'languages']));
        self::assertSame($basePath . '/api/modal/languages/15/edit', $router->url('admin.api.modal.edit', ['module' => 'languages', 'id' => 15]));
        self::assertSame($basePath . '/api/editor/languages/15/release', $router->url('admin.api.editor.release', ['module' => 'languages', 'id' => 15]));
        self::assertSame($basePath . '/api/editor/cleanup', $router->url('admin.api.editor.cleanup'));
        self::assertSame($basePath . '/api/notifications/indicator', $router->url('admin.api.notifications.indicator'));
        self::assertSame($basePath . '/api/session/heartbeat', $router->url('admin.session.heartbeat'));
        self::assertSame($basePath . '/login', $router->url('admin.login'));
        self::assertSame($basePath . '/system/users/ajax/42', $router->url('admin.system.module.ajax.entity', ['module' => 'users', 'id' => 42]));
        self::assertSame($basePath . '/resources/i18n/admin', $router->url('admin.resources.i18n', ['group' => 'admin']));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function basePaths(): iterable
    {
        yield 'default host' => ['/admin'];
        yield 'alternative host' => ['/backoffice'];
    }

    #[DataProvider('invalidBasePaths')]
    public function testItRejectsAmbiguousOrNonPathBasePaths(string $basePath): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AdminRoutingConfiguration($basePath);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBasePaths(): iterable
    {
        yield 'empty path' => [''];
        yield 'root path' => ['/'];
        yield 'relative path' => ['admin'];
        yield 'query string' => ['/admin?tab=users'];
        yield 'fragment' => ['/admin#users'];
    }

    /**
     * Vytvari registry s builtin System moduly pro overeni canonical namespace
     */
    private function modules(): AdminModuleRegistry
    {
        $registry = new AdminModuleRegistry(new AdminNavigationGroupRegistry());
        $definitions = [
            new \Lemonade\Admin\System\Audit\AuditModuleDefinition(),
            new \Lemonade\Admin\System\Languages\LanguagesModuleDefinition(),
            new \Lemonade\Admin\System\Modules\ModulesModuleDefinition(),
            new \Lemonade\Admin\System\Notifications\NotificationsModuleDefinition(),
            new \Lemonade\Admin\System\Roles\RolesModuleDefinition(),
            new \Lemonade\Admin\System\Translations\TranslationsModuleDefinition(),
            new \Lemonade\Admin\System\Users\UsersModuleDefinition(),
            $this->cmsNewsDefinition(),
        ];
        foreach ($definitions as $definition) {
            $registry->register($definition);
        }

        return $registry;
    }

    /**
     * Vytvari CMS modul pro overeni ownership-based management rout
     */
    private function cmsNewsDefinition(): AdminModuleDefinitionInterface
    {
        return new class implements AdminModuleDefinitionInterface {
            public function code(): string
            {
                return 'cms.news';
            }

            public function adminMetadata(): AdminModuleMetadata
            {
                return new AdminModuleMetadata(
                    nameKey: 'news.module.name',
                    icon: AdminIcon::JournalText,
                    navigationGroup: AdminNavigationGroup::Cms,
                    navigationOrder: 10,
                    routeSegment: 'news',
                );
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
}
