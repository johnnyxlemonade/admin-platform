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

namespace Lemonade\Admin\Tests\Unit\Http;

use Lemonade\Admin\Http\Middleware\AdminInstallationGuard;
use Lemonade\Admin\Install\Http\Controller\InstallController;
use Lemonade\Admin\Install\InstallationStateInterface;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Cms\Routing\Locale\PublicLocaleRoutingMiddleware;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Verifies HTTP behavior before and after the installation marker is written
 */
final class AdminInstallationGuardTest extends TestCase
{
    public function testUninstalledPublicRequestRedirectsBeforeThePublicRuntime(): void
    {
        $handler = new CapturingInstallationRequestHandler();

        $response = $this->guard()->process(new ServerRequest('GET', '/'), $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/install', $response->getHeaderLine('Location'));
        self::assertNull($handler->request);
    }

    public function testInstallerRequestBypassesThePublicLocaleRuntime(): void
    {
        $handler = new CapturingInstallationRequestHandler();

        $this->guard()->process(new ServerRequest('GET', '/admin/install'), $handler);

        self::assertNotNull($handler->request);
        self::assertTrue((bool) $handler->request->getAttribute(PublicLocaleRoutingMiddleware::BYPASS_ATTRIBUTE));
    }

    public function testUpgradeRequestRequiresInitialInstallationToBeCompleted(): void
    {
        $handler = new CapturingInstallationRequestHandler();

        $response = $this->guard()->process(new ServerRequest('GET', '/admin/upgrade'), $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/install', $response->getHeaderLine('Location'));
        self::assertNull($handler->request);
    }

    public function testInstalledPublicRequestContinues(): void
    {
        $handler = new CapturingInstallationRequestHandler();
        $request = new ServerRequest('GET', '/');

        $response = $this->guard(installed: true)->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($request, $handler->request);
    }

    public function testUninstalledPostRequiresInstallation(): void
    {
        $handler = new CapturingInstallationRequestHandler();
        $response = $this->guard()->process(new ServerRequest('POST', '/'), $handler);

        self::assertSame(503, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('installation_required', $body['error']['code']);
        self::assertSame('/admin/install', $body['installerUrl']);
        self::assertNull($handler->request);
    }

    private function guard(bool $installed = false): AdminInstallationGuard
    {
        $state = self::createStub(InstallationStateInterface::class);
        $state->method('isInstalled')->willReturn($installed);
        $router = new Router();
        $router->getNamed(
            name: 'admin.install',
            path: '/admin/install',
            action: ControllerAction::for(InstallController::class, 'index'),
        );

        return new AdminInstallationGuard(
            installation: $state,
            router: $router,
            responses: new Psr17Factory(),
            routing: new AdminRoutingConfiguration('/admin'),
        );
    }
}

/**
 * Captures the request passed downstream by the installation guard
 */
final class CapturingInstallationRequestHandler implements RequestHandlerInterface
{
    public ?ServerRequestInterface $request = null;

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->request = $request;

        return (new Psr17Factory())->createResponse();
    }
}
