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

namespace Lemonade\Admin\System\Users;

use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Dashboard\DashboardWidgetRegistry;
use Lemonade\Admin\DataGrid\DataGridRegistry;
use Lemonade\Admin\Editor\EditorRegistry;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Admin\System\Users\Actions\UsersActionRegistrar;
use Lemonade\Admin\System\Users\Dashboard\UsersDashboardWidgetProvider;
use Lemonade\Admin\System\Users\DataGrid\UsersDataGrid;
use Lemonade\Admin\System\Users\Editor\UsersEditor;
use Lemonade\Admin\System\Users\Http\Controller\UsersProfileController;
use Lemonade\Admin\System\Users\Routing\UsersProfileRouteRegistrar;
use Lemonade\Admin\System\Users\Validation\PermissionOverridesRule;
use Lemonade\Admin\System\Users\Validation\RoleAssignmentsRule;
use Lemonade\Admin\System\Users\Validation\UniqueUserEmailRule;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\Validation\Rule\RuleRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;

/**
 * Registers runtime contributions for the Users capability within the shared Admin registry
 */
final readonly class UsersModuleProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Explicitly attaches a pre-defined dashboard contribution before the container freeze boundary
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(UsersProfileController::class, UsersProfileController::class);
        $container->singleton(UsersActionRegistrar::class, UsersActionRegistrar::class);
    }

    /**
     * Connects to runtime resources and registry contributions after definitions have been finalized
     */
    public function boot(ContainerInterface $container): void
    {
        $definition = new UsersModuleDefinition();
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'system.users');
        $container->get(ViewResourceRegistry::class)->register('users', __DIR__ . '/Resources/views');
        $container->get(ClientTranslationGroupRegistry::class)->register('users');
        $container->get(AdminModuleRegistry::class)->register($definition);
        $container->get(DataGridRegistry::class)->register($definition->code(), UsersDataGrid::class);
        $container->get(EditorRegistry::class)->register($definition->code(), UsersEditor::class);
        $container->get(ModulePageRegistry::class)->registerIndex($definition->code(), UsersModulePageProvider::class);
        $container->get(ModulePageRegistry::class)->registerEditor($definition->code(), UsersModulePageProvider::class);
        $container->get(DashboardWidgetRegistry::class)->registerProvider(UsersDashboardWidgetProvider::class);
        $container->get(UsersActionRegistrar::class)->register();
        $container->get(AuditEventPresentationRegistry::class)->registerModuleDefinition($definition);
        $container->get(RuleRegistry::class)->addRule('system_users_unique_email', UniqueUserEmailRule::class);
        $container->get(RuleRegistry::class)->addRule('system_users_role', RoleAssignmentsRule::class);
        $container->get(RuleRegistry::class)->addRule('system_users_permission_overrides', PermissionOverridesRule::class);
        $container->get(PermissionCatalogRegistry::class)->register(...$definition->permissionDefinitions());
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(UsersProfileRouteRegistrar::class));
    }
}
