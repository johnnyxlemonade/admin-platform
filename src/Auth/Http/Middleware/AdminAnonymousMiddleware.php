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

namespace Lemonade\Admin\Auth\Http\Middleware;

use Lemonade\Admin\Auth\AuthenticationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Redirects a logged-in user from anonymous authentication routes
 */
final readonly class AdminAnonymousMiddleware implements MiddlewareInterface
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private CurrentPrincipalProviderInterface $currentPrincipal,
        private AuthenticationService $authentication,
        private Psr17Factory $responses,
        private AdminRoutingConfiguration $routing,
    ) {}

    /**
     * Handles the anonymous authentication route based on the current identity
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->authentication->hasActiveSession() && $this->currentPrincipal->currentPrincipal() !== null) {
            return $this->responses->createResponse(302)->withHeader('Location', $this->routing->basePath);
        }

        return $handler->handle($request);
    }
}
