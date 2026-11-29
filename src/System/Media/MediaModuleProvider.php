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

namespace Lemonade\Admin\System\Media;

use Lemonade\Admin\Authorization\PermissionCatalogRegistry;
use Lemonade\Admin\DataGrid\DataGridRegistry;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Admin\System\Media\DataGrid\MediaDataGrid;
use Lemonade\Admin\System\Media\Http\Controller\MediaDownloadController;
use Lemonade\Admin\System\Media\Http\Controller\MediaFilePresentationController;
use Lemonade\Admin\System\Media\Routing\MediaRouteRegistrar;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;

/**
 * Registers a thin administrative presentation layer on top of the shared system_file contract
 */
final readonly class MediaModuleProvider implements ServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Registers scoped HTTP controllers for the module
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(MediaDownloadController::class, MediaDownloadController::class);
        $container->scoped(MediaFilePresentationController::class, MediaFilePresentationController::class);
    }

    /**
     * Connects to media resources and registers contributions after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $definition = new MediaModuleDefinition();
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'system.media');
        $container->get(ClientTranslationGroupRegistry::class)->register('media');
        $container->get(AdminModuleRegistry::class)->register($definition);
        $container->get(PermissionCatalogRegistry::class)->register(...$definition->permissionDefinitions());
        $container->get(DataGridRegistry::class)->register($definition->code(), MediaDataGrid::class);
        $container->get(ModulePageRegistry::class)->registerIndex($definition->code(), MediaModulePageProvider::class);
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(MediaRouteRegistrar::class));
    }
}
