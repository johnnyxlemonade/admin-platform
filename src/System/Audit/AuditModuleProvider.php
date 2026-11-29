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

use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\Dashboard\DashboardWidgetRegistry;
use Lemonade\Admin\DataGrid\DataGridRegistry;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Admin\System\Audit\Dashboard\AuditDashboardWidgetProvider;
use Lemonade\Admin\System\Audit\Dashboard\MyLoginsDashboardWidgetProvider;
use Lemonade\Admin\System\Audit\DataGrid\AuditDataGrid;
use Lemonade\Admin\System\Audit\Models\AuditLogModel;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;

/**
 * Registers a read-only audit module, its DataGrid, and dashboard widgets
 */
final readonly class AuditModuleProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Registers audit module services, grids, and widgets
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(PersonalLoginAuditReaderInterface::class, static fn(ContainerInterface $container): AuditLogModel => $container->get(AuditLogModel::class));
    }

    /**
     * Connects to audit resources and registry contributions after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $definition = new AuditModuleDefinition();
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'system.audit');
        $container->get(ViewResourceRegistry::class)->register('audit', __DIR__ . '/Resources/views');
        $container->get(ClientTranslationGroupRegistry::class)->register('audit');
        $container->get(AdminModuleRegistry::class)->register($definition);
        $container->get(DataGridRegistry::class)->register($definition->code(), AuditDataGrid::class);
        $container->get(ModulePageRegistry::class)->registerIndex($definition->code(), AuditModulePageProvider::class);
        $container->get(DashboardWidgetRegistry::class)->registerProvider(AuditDashboardWidgetProvider::class);
        $container->get(DashboardWidgetRegistry::class)->registerProvider(MyLoginsDashboardWidgetProvider::class);
        $container->get(PermissionCatalogRegistry::class)->register(...$definition->permissionDefinitions());
    }
}
