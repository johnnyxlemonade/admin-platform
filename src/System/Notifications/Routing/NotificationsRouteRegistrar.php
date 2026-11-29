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

namespace Lemonade\Admin\System\Notifications\Routing;

use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Admin\System\Notifications\Http\Controller\NotificationsAudienceOptionsController;
use Lemonade\Admin\System\Notifications\Http\Controller\NotificationsExportController;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Registers export and audience election routes
 */
final readonly class NotificationsRouteRegistrar implements AdminRouteRegistrarInterface
{
    public function id(): string
    {
        return 'system.notifications';
    }

    public function priority(): int
    {
        return 310;
    }

    /**
     * Adds authenticated endpoints and CSRF protection for the mutation export
     */
    public function registerRoutes(Router $router): void
    {
        $router->postNamed(
            name: 'admin.notifications.export',
            path: '/system/notifications/export',
            action: ControllerAction::for(
                controllerClass: NotificationsExportController::class,
                method: 'export',
            ),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);

        $router->getNamed(
            name: 'admin.notifications.audience.users',
            path: '/system/notifications/audience/users',
            action: ControllerAction::for(
                controllerClass: NotificationsAudienceOptionsController::class,
                method: 'users',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);
    }
}
