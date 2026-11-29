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

namespace Lemonade\Admin\Auth;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Auth\Audit\AuthenticationAuditPresentationRegistrar;
use Lemonade\Admin\Auth\Http\Controller\ForgotPasswordController;
use Lemonade\Admin\Auth\Http\Controller\LoginController;
use Lemonade\Admin\Auth\Http\Controller\MfaController;
use Lemonade\Admin\Auth\Http\Controller\SessionHeartbeatController;
use Lemonade\Admin\Auth\Http\Controller\SessionLockController;
use Lemonade\Admin\Auth\Routing\AdminAuthRouteRegistrar;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Localization\ClientTranslationGroupRegistry;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use Lemonade\Framework\View\ViewResourceRegistry;

/**
 * Registers administrator login services
 */
final readonly class AdminAuthServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Defines the shared Admin infrastructure required for login
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Registers the administration login services, routes, and resources
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(AuthenticationService::class, AuthenticationService::class);
        $container->scoped(CurrentUserProvider::class, CurrentUserProvider::class);
        $container->alias(CurrentPrincipalProviderInterface::class, CurrentUserProvider::class);
        $container->scoped(AuthPageRenderer::class, AuthPageRenderer::class);
        $container->scoped(LoginController::class, LoginController::class);
        $container->scoped(MfaController::class, MfaController::class);
        $container->scoped(ForgotPasswordController::class, ForgotPasswordController::class);
        $container->scoped(SessionHeartbeatController::class, SessionHeartbeatController::class);
        $container->scoped(SessionLockController::class, SessionLockController::class);
    }

    /**
     * Registers authentication routes, resources, and audit presentation after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(AdminAuthRouteRegistrar::class));
        $container->get(TranslationResourceRegistry::class)->register(__DIR__ . '/Resources/lang', 'admin.auth');
        $container->get(ViewResourceRegistry::class)->register('admin-auth', __DIR__ . '/Resources/views');
        $container->get(ClientTranslationGroupRegistry::class)->register('auth');
        $container->get(AuthenticationAuditPresentationRegistrar::class)->register();
    }
}
