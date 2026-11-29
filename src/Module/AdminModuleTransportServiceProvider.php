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

namespace Lemonade\Admin\Module;

use Lemonade\Admin\Action\Http\Controller\ModuleActionController;
use Lemonade\Admin\Action\ModuleActionDispatcher;
use Lemonade\Admin\Action\Presentation\ModuleActionPresentationFactory;
use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Http\Controller\DataGridController;
use Lemonade\Admin\Http\Controller\ModuleController;
use Lemonade\Admin\Routing\AdminModuleRouteRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers a shared HTTP transport and registry, to which admin modules contribute
 */
final readonly class AdminModuleTransportServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Defines the shared infrastructure required for the transport of the admin module
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Stores the DataGrid, action, and page registry with shared controllers for the module
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(ModuleProviderResolver::class, ModuleProviderResolver::class);
        $container->scoped(ModuleActionDispatcher::class, ModuleActionDispatcher::class);
        $container->scoped(ModuleActionPresentationFactory::class, ModuleActionPresentationFactory::class);
        $container->scoped(ModuleController::class, ModuleController::class);
        $container->scoped(DataGridController::class, DataGridController::class);
        $container->scoped(ModuleActionController::class, ModuleActionController::class);
    }

    /**
     * Registers a shared module transport route after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(AdminModuleRouteRegistrar::class));
    }
}
