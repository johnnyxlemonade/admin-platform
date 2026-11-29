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

namespace Lemonade\Admin\Presentation\Routing;

use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Admin\Presentation\Http\Controller\AdminFileUploadController;
use Lemonade\Admin\Routing\AdminRouteRegistrarInterface;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Security\Csrf\CsrfMiddleware;

/**
 * Registers shared mutation endpoints for the image upload component
 */
final readonly class AdminFileUploadRouteRegistrar implements AdminRouteRegistrarInterface
{
    /**
     * Returns a stable identifier for the shared image upload route
     */
    public function id(): string
    {
        return 'admin.file-upload';
    }

    /**
     * Returns a priority value that is higher than the default transport module priority
     */
    public function priority(): int
    {
        return 850;
    }

    /**
     * Adds authenticated and CSRF-protected variations of the original image
     */
    public function registerRoutes(Router $router): void
    {
        $router->getNamed(
            name: 'admin.file.collection.index',
            path: '/files/{module}/{usage}/{entity}',
            action: ControllerAction::for(AdminFileUploadController::class, 'collection'),
        )->middleware(AdminAuthenticationMiddleware::class);
        $router->postNamed(
            name: 'admin.file.chunk.start',
            path: '/files/{module}/{usage}/{entity}/chunks',
            action: ControllerAction::for(AdminFileUploadController::class, 'start'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->postNamed(
            name: 'admin.file.chunk.append',
            path: '/files/chunks/{uploadId}',
            action: ControllerAction::for(AdminFileUploadController::class, 'append'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->postNamed(
            name: 'admin.file.chunk.complete',
            path: '/files/chunks/{uploadId}/complete',
            action: ControllerAction::for(AdminFileUploadController::class, 'complete'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->postNamed(
            name: 'admin.file.chunk.abort',
            path: '/files/chunks/{uploadId}/abort',
            action: ControllerAction::for(AdminFileUploadController::class, 'abort'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->postNamed(
            name: 'admin.file.collection.remove',
            path: '/files/{module}/{usage}/{entity}/{file}/remove',
            action: ControllerAction::for(AdminFileUploadController::class, 'removeCollectionFile'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->postNamed(
            name: 'admin.file.collection.reorder',
            path: '/files/{module}/{usage}/{entity}/reorder',
            action: ControllerAction::for(AdminFileUploadController::class, 'reorder'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
        $router->getNamed(
            name: 'admin.file.collection.rename.modal',
            path: '/files/{module}/{usage}/{entity}/{file}/rename',
            action: ControllerAction::for(AdminFileUploadController::class, 'renameModal'),
        )->middleware(AdminAuthenticationMiddleware::class);
        $router->postNamed(
            name: 'admin.file.collection.rename',
            path: '/files/{module}/{usage}/{entity}/{file}/rename',
            action: ControllerAction::for(AdminFileUploadController::class, 'rename'),
        )->middleware(AdminAuthenticationMiddleware::class, CsrfMiddleware::class);
    }
}
