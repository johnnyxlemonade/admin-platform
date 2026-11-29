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

namespace Lemonade\Admin\System\Translations;

use Lemonade\Admin\Action\StandardEditorAction;
use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\DataGrid\DataGridRegistry;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\EditorRegistry;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Admin\System\Translations\Actions\TranslationsActionRegistrar;
use Lemonade\Admin\System\Translations\DataGrid\TranslationsDataGrid;
use Lemonade\Admin\System\Translations\Editor\TranslationsEditor;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;

/**
 * Registers the source projection, editor, and action transport module for translation
 */
final readonly class TranslationsModuleProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Connects module registries and resources before the container freeze boundary
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(TranslationsActionRegistrar::SAVE_HANDLER, static fn(ContainerInterface $container): StandardEditorAction => StandardEditorAction::save($container->get(EditorDispatcher::class), 'system.translations'));
        $container->singleton(TranslationsActionRegistrar::class, TranslationsActionRegistrar::class);
    }

    /**
     * Connects to translation resources and registry contributions after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $definition = new TranslationsModuleDefinition();
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'system.translations');
        $container->get(ClientTranslationGroupRegistry::class)->register('translations');
        $container->get(AdminModuleRegistry::class)->register($definition);
        $container->get(PermissionCatalogRegistry::class)->register(...$definition->permissionDefinitions());
        $container->get(DataGridRegistry::class)->register($definition->code(), TranslationsDataGrid::class);
        $container->get(EditorRegistry::class)->register($definition->code(), TranslationsEditor::class);
        $container->get(ModulePageRegistry::class)->registerIndex($definition->code(), TranslationsModulePageProvider::class);
        $container->get(ModulePageRegistry::class)->registerModalEditor($definition->code(), TranslationsModulePageProvider::class);
        $container->get(TranslationsActionRegistrar::class)->register();
        $container->get(AuditEventPresentationRegistry::class)->registerModuleDefinition($definition);
    }
}
