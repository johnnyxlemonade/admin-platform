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

namespace Lemonade\Admin\Tests\Unit\Install;

use Lemonade\Admin\Install\Http\Controller\InstallController;
use Lemonade\Admin\Install\Routing\InstallRouteRegistrar;
use Lemonade\Framework\Routing\Router;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the separate HTTP inputs during the initial installation and upgrade workflow
 */
final class InstallRouteRegistrarTest extends TestCase
{
    /**
     * Verifies that the installer and upgrade processes have separate route names and controllers
     */
    public function testItRegistersSeparateInitialInstallAndUpgradeFlows(): void
    {
        $router = new Router();
        $router->group('/admin', static function (Router $router): void {
            (new InstallRouteRegistrar())->registerRoutes($router);
        });

        self::assertSame(InstallController::class, $router->match(new ServerRequest('GET', '/admin/install'))->controller());
        self::assertSame('index', $router->match(new ServerRequest('GET', '/admin/install'))->action());
        self::assertSame('run', $router->match(new ServerRequest('POST', '/admin/install'))->action());
        self::assertSame('upgrade', $router->match(new ServerRequest('GET', '/admin/upgrade'))->action());
        self::assertSame('runUpgrade', $router->match(new ServerRequest('POST', '/admin/upgrade'))->action());
    }
}
