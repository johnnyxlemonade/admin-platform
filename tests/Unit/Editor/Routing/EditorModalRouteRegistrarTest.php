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

namespace Lemonade\Admin\Tests\Unit\Editor\Routing;

use Lemonade\Admin\Editor\Http\Controller\EditorModalController;
use Lemonade\Admin\Editor\Routing\EditorModalRouteRegistrar;
use Lemonade\Admin\Http\Controller\AdminErrorController;
use Lemonade\Admin\Routing\AdminErrorRouteRegistrar;
use Lemonade\Framework\Routing\Router;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class EditorModalRouteRegistrarTest extends TestCase
{
    /**
     * Verifies the canonical create and edit URL for the shared modal transport
     */
    public function testItRegistersGenericModalCreateAndEditRoutes(): void
    {
        $router = $this->router();

        $create = $router->match(new ServerRequest('GET', '/admin/api/modal/languages/create'));
        $edit = $router->match(new ServerRequest('GET', '/admin/api/modal/languages/15/edit'));

        self::assertSame(EditorModalController::class, $create->controller());
        self::assertSame('create', $create->action());
        self::assertSame(EditorModalController::class, $edit->controller());
        self::assertSame('edit', $edit->action());
    }

    /**
     * Verifies that the legacy system modal route is not registered
     */
    public function testItDoesNotRegisterLegacySystemModalRoutes(): void
    {
        $match = $this->router()->match(new ServerRequest('GET', '/admin/system/languages/create/modal'));

        self::assertSame(AdminErrorController::class, $match->controller());
        self::assertSame('notFound', $match->action());
    }

    /**
     * Registers a shared transport with a fallback for unknown Admin URLs
     */
    private function router(): Router
    {
        $router = new Router();
        $router->group('/admin', static function (Router $router): void {
            (new EditorModalRouteRegistrar())->registerRoutes($router);
            (new AdminErrorRouteRegistrar())->registerRoutes($router);
        });

        return $router;
    }
}
