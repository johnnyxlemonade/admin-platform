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

namespace Lemonade\Admin\Install\Routing;

use Lemonade\Admin\Http\Middleware\AdminLoginAjaxCsrfMiddleware;
use Lemonade\Admin\Install\Http\Controller\InstallController;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Registers the routes required for application installation
 */
final readonly class InstallRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Returns a stable identifier for the route registrators
     */
    public function id(): string
    {
        return 'admin.install';
    }

    /**
     * Returns the registration order
     */
    public function priority(): int
    {
        return 90;
    }

    /**
     * Registers installation HTTP routes
     */
    public function registerRoutes(Router $router): void
    {
        $router->getNamed(
            name: 'admin.install',
            path: '/install',
            action: ControllerAction::for(
                controllerClass: InstallController::class,
                method: 'index',
            ),
        );

        $router->postNamed(
            name: 'admin.install.run',
            path: '/install',
            action: ControllerAction::for(
                controllerClass: InstallController::class,
                method: 'run',
            ),
        )->middleware(
            AdminLoginAjaxCsrfMiddleware::class,
            CsrfMiddleware::class,
        );

        $router->getNamed(
            name: 'admin.upgrade',
            path: '/upgrade',
            action: ControllerAction::for(
                controllerClass: InstallController::class,
                method: 'upgrade',
            ),
        );

        $router->postNamed(
            name: 'admin.upgrade.run',
            path: '/upgrade',
            action: ControllerAction::for(
                controllerClass: InstallController::class,
                method: 'runUpgrade',
            ),
        )->middleware(
            AdminLoginAjaxCsrfMiddleware::class,
            CsrfMiddleware::class,
        );
    }
}
