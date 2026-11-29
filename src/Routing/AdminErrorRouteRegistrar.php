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

namespace Lemonade\Admin\Routing;

use Lemonade\Admin\Http\Controller\AdminErrorController;
use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;

/**
 * Captures an unknown administrative route before the public CMS fallback
 */
final readonly class AdminErrorRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Returns a stable registration identifier
     */
    public function id(): string
    {
        return 'admin.error-fallback';
    }

    /**
     * Returns the priority over the public fallback
     */
    public function priority(): int
    {
        return 9900;
    }

    /**
     * Registers a protected fallback route for unknown admin paths
     */
    public function registerRoutes(Router $router): void
    {
        $router->getNamed(
            name: 'admin.error.not-found',
            path: '/{path:any}',
            action: ControllerAction::for(
                controllerClass: AdminErrorController::class,
                method: 'notFound',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);

        $router->post(
            path: '/{path:any}',
            action: ControllerAction::for(
                controllerClass: AdminErrorController::class,
                method: 'notFound',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);
    }
}
