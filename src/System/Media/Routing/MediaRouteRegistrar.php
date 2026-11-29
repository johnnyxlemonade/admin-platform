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

namespace Lemonade\Admin\System\Media\Routing;

use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Admin\System\Media\Http\Controller\MediaDownloadController;
use Lemonade\Admin\System\Media\Http\Controller\MediaFilePresentationController;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Registers an authenticated download of the original file from the Media catalog
 */
final readonly class MediaRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Returns a stable Media capability route identifier
     */
    public function id(): string
    {
        return 'system.media';
    }

    /**
     * Returns a priority value that is higher than the default transport module priority
     */
    public function priority(): int
    {
        return 310;
    }

    /**
     * Adds an authenticated endpoint for a private file origin
     */
    public function registerRoutes(Router $router): void
    {
        $router->getNamed(
            name: 'admin.media.download',
            path: '/system/media/{file}/download',
            action: ControllerAction::for(
                controllerClass: MediaDownloadController::class,
                method: 'download',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);
        $router->getNamed(
            name: 'admin.media.presentation.modal',
            path: '/system/media/{file}/presentation',
            action: ControllerAction::for(
                controllerClass: MediaFilePresentationController::class,
                method: 'modal',
            ),
        )->middleware(AdminAuthenticationMiddleware::class);
        $router->postNamed(
            name: 'admin.media.presentation.save',
            path: '/system/media/{file}/presentation',
            action: ControllerAction::for(
                controllerClass: MediaFilePresentationController::class,
                method: 'save',
            ),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
    }
}
