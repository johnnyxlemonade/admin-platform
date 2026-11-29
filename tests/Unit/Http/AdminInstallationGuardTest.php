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
use Lemonade\Admin\Install\InstallationCompletion;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Cms\Routing\Locale\PublicLocaleRoutingMiddleware;
use Lemonade\Framework\Core\Context\ApplicationContextFactory;
use Lemonade\Framework\Filesystem\Manager\DirectoryManager;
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
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/installation-guard-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            (new DirectoryManager())->delete($this->root);
        }
    }

    public function testUninstalledPublicRequestRedirectsBeforeThePublicRuntime(): void
    {
        $handler = new CapturingInstallationRequestHandler();

        $response = $this->guard()->process(new ServerRequest('GET', '/'), $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/install', $response->getHeaderLine('Location'));
        self::assertNull($handler->request);
    }

    public function testInstallerRequestBypassesThePublicLocaleRuntimeWithoutStateRead(): void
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

    public function testGuardSeesInstallationCompletedByAnotherInstance(): void
    {
        $guard = $this->guard();
        $handler = new CapturingInstallationRequestHandler();
        $request = new ServerRequest('GET', '/');

        self::assertSame(302, $guard->process($request, $handler)->getStatusCode());
        $this->completion()->markInstalled();
        $guard->process($request, $handler);

        self::assertSame($request, $handler->request);
    }

    private function completion(): InstallationCompletion
    {
        $context = (new ApplicationContextFactory())->create($this->root);

        return new InstallationCompletion($context, new DirectoryManager());
    }

    private function guard(): AdminInstallationGuard
    {
        $router = new Router();
        $router->getNamed(
            name: 'admin.install',
            path: '/admin/install',
            action: ControllerAction::for(InstallController::class, 'index'),
        );

        return new AdminInstallationGuard(
            installation: $this->completion(),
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
