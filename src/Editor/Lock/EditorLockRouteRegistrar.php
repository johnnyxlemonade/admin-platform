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

namespace Lemonade\Admin\Editor\Lock;

use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Processes the data required for the administrative editor
 */
final readonly class EditorLockRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Processes the value of 'id' in the editor configuration
     */
    public function id(): string
    {
        return 'admin.api.editor';
    }

    /**
     * Handles the priority value in the editor configuration
     */
    public function priority(): int
    {
        return 400;
    }

    /**
     * Processes the `registerroutes` value in the editor configuration
     */
    public function registerRoutes(Router $router): void
    {
        $router->postNamed(
            name: 'admin.api.editor.cleanup',
            path: '/api/editor/cleanup',
            action: ControllerAction::for(
                controllerClass: EditorLockController::class,
                method: 'cleanup',
            ),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);

        $router->postNamed(
            name: 'admin.api.editor.release',
            path: '/api/editor/{module}/{id}/release',
            action: ControllerAction::for(
                controllerClass: EditorLockController::class,
                method: 'release',
            ),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
    }
}
