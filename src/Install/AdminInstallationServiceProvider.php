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

namespace Lemonade\Admin\Install;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Install\Http\Controller\InstallController;
use Lemonade\Admin\Install\Routing\InstallRouteRegistrar;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Framework\Cli\CommandDefinition;
use Lemonade\Framework\Cli\CommandRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;

/**
 * Registers the installer, upgrade routes and installation maintenance command
 */
final readonly class AdminInstallationServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Requires the shared Admin registries during installer registration
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Binds installer diagnostics and the request-scoped installation controller
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->transient(
            InstallationStateInterface::class,
            static fn(ContainerInterface $container): InstallationService => $container->get(InstallationService::class),
        );
        $container->scoped(InstallController::class, InstallController::class);
    }

    /**
     * Registers the CLI command, HTTP routes and installer view and translation resources
     */
    public function boot(ContainerInterface $container): void
    {
        if (method_exists($container, 'isBound') && $container->isBound(CommandRegistry::class)) {
            $container->get(CommandRegistry::class)->registerDefinition(new CommandDefinition(
                name: InstallationCommand::NAME,
                commandClass: InstallationCommand::class,
                description: InstallationCommand::DESCRIPTION,
            ));
        }
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(InstallRouteRegistrar::class));

        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'admin.install');
        $container->get(ViewResourceRegistry::class)->register('admin-install', __DIR__ . '/Resources/views');
        $container->get(ClientTranslationGroupRegistry::class)->register('install');
    }
}
