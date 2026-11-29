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

use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Authorization\AuthorizationService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Verifies the HTTP request before processing within the administration context
 */
final readonly class AdminAuthorizationRequestCacheMiddleware implements MiddlewareInterface
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private CurrentUserProvider $currentUser,
        private AuthorizationService $authorization,
    ) {}

    /**
     * Handles the `process` step in the HTTP administration flow
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->currentUser->invalidate();
        $this->authorization->invalidate();

        return $handler->handle($request);
    }
}
