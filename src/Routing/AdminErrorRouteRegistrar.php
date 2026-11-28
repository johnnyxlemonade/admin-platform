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
 * Zachytava neznamou administracni cestu pred verejnym CMS fallbackem
 */
final readonly class AdminErrorRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Vrati stabilni identifikator registrace rout
     */
    public function id(): string
    {
        return 'admin.error-fallback';
    }

    /**
     * Vrati prioritu pred verejnym fallbackem
     */
    public function priority(): int
    {
        return 9900;
    }

    /**
     * Zaregistruje chraneny fallback pro nezname admin cesty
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
