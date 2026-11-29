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

namespace Lemonade\Admin\Http\Middleware;

use Lemonade\Admin\Install\InstallationCompletion;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Cms\Routing\Locale\PublicLocaleRoutingMiddleware;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Guards public and Admin requests until the installation completion marker exists
 */
final readonly class AdminInstallationGuard implements MiddlewareInterface
{
    public function __construct(
        private InstallationCompletion $installation,
        private Router $router,
        private Psr17Factory $responses,
        private AdminRoutingConfiguration $routing,
    ) {}

    /**
     * Passes installer requests through without public locale routing and directs other requests to setup when required
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if ($this->isInstallerPath($path)) {
            return $handler->handle($request->withAttribute(PublicLocaleRoutingMiddleware::BYPASS_ATTRIBUTE, true));
        }
        if ($this->installation->isInstalled()) {
            return $handler->handle($request);
        }

        $installerUrl = $this->router->url('admin.install');
        if ($this->isStructuredRequest($request)) {
            return $this->jsonRequiredResponse($installerUrl);
        }

        return $this->responses->createResponse(302)->withHeader('Location', $installerUrl);
    }

    /**
     * Returns the installer URL with HTTP 503 for structured requests
     */
    private function jsonRequiredResponse(string $installerUrl): ResponseInterface
    {
        return $this->responses->createResponse(HttpStatusCode::SERVICE_UNAVAILABLE->value)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($this->responses->createStream(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'installation_required',
                    'message' => 'Application installation is required.',
                    'installerUrl' => $installerUrl,
                ],
                'installerUrl' => $installerUrl,
            ], JSON_THROW_ON_ERROR)));
    }

    private function isInstallerPath(string $path): bool
    {
        return $path === $this->routing->path('/install') || str_starts_with($path, $this->routing->path('/install/'));
    }

    private function isStructuredRequest(ServerRequestInterface $request): bool
    {
        $method = strtoupper($request->getMethod());
        $accept = strtolower($request->getHeaderLine('Accept'));
        $requestedWith = strtolower($request->getHeaderLine('X-Requested-With'));

        return !in_array($method, ['GET', 'HEAD'], true)
            || str_contains($accept, 'application/json')
            || $requestedWith === 'xmlhttprequest';
    }
}
