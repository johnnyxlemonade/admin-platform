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

namespace Lemonade\Admin\Dashboard\Routing;

use Lemonade\Admin\Dashboard\Http\Controller\DashboardApiController;
use Lemonade\Admin\Dashboard\Http\Controller\DashboardController;
use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Registers dashboard routes
 */
final readonly class DashboardRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Returns a stable registration identifier
     */
    public function id(): string
    {
        return 'admin.dashboard.widgets';
    }

    /**
     * Returns the priority of the dashboard route
     */
    public function priority(): int
    {
        return 500;
    }

    /**
     * Registers a protected dashboard page and API routes
     */
    public function registerRoutes(Router $router): void
    {
        $router->getNamed(
            name: 'admin.dashboard',
            path: '/',
            action: ControllerAction::for(
                controllerClass: DashboardController::class,
                method: 'index',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);
        $router->getNamed(
            name: 'admin.api.dashboard',
            path: '/api/dashboard',
            action: ControllerAction::for(
                controllerClass: DashboardApiController::class,
                method: 'dashboard',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);

        $router->getNamed(
            name: 'admin.api.dashboard.widget',
            path: '/api/dashboard/widgets/{widgetCode}',
            action: ControllerAction::for(
                controllerClass: DashboardApiController::class,
                method: 'content',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);

        $router->postNamed(
            name: 'admin.dashboard.widgets.ajax',
            path: '/dashboard/widgets/ajax',
            action: ControllerAction::for(
                controllerClass: DashboardApiController::class,
                method: 'action',
            ),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
    }
}
