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

namespace Lemonade\Admin\System\Roles;

use Lemonade\Admin\Action\StandardEditorAction;
use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\DataGrid\DataGridRegistry;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\EditorRegistry;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Admin\System\Roles\Actions\RolesActionRegistrar;
use Lemonade\Admin\System\Roles\DataGrid\RolesDataGrid;
use Lemonade\Admin\System\Roles\Editor\RolesEditor;
use Lemonade\Admin\System\Roles\Validation\RolePermissionsRule;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\Validation\Rule\RuleRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;

/**
 * Registers the runtime contributions module role in the shared Admin registry
 */
final readonly class RolesModuleProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Connects role module services, presentation registry, resources, and migration
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(RolesActionRegistrar::SAVE_HANDLER, static fn(ContainerInterface $container): StandardEditorAction => StandardEditorAction::save($container->get(EditorDispatcher::class), 'system.roles'));
        $container->scoped(RolesActionRegistrar::CREATE_HANDLER, static fn(ContainerInterface $container): StandardEditorAction => StandardEditorAction::create($container->get(EditorDispatcher::class), 'system.roles'));
        $container->singleton(RolesActionRegistrar::class, RolesActionRegistrar::class);
    }

    /**
     * Connects to Roles resources and registry contributions after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $definition = new RolesModuleDefinition();
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'system.roles');
        $container->get(ViewResourceRegistry::class)->register('roles', __DIR__ . '/Resources/views');
        $container->get(ClientTranslationGroupRegistry::class)->register('roles');
        $container->get(PermissionCatalogRegistry::class)->register(...$definition->permissionDefinitions());
        $container->get(AdminModuleRegistry::class)->register($definition);
        $container->get(DataGridRegistry::class)->register($definition->code(), RolesDataGrid::class);
        $container->get(EditorRegistry::class)->register($definition->code(), RolesEditor::class);
        $container->get(ModulePageRegistry::class)->registerIndex($definition->code(), RolesModulePageProvider::class);
        $container->get(ModulePageRegistry::class)->registerEditor($definition->code(), RolesModulePageProvider::class);
        $container->get(RolesActionRegistrar::class)->register();
        $container->get(AuditEventPresentationRegistry::class)->registerModuleDefinition($definition);
        $container->get(RuleRegistry::class)->addRule('system_roles_permissions', RolePermissionsRule::class);
    }
}
