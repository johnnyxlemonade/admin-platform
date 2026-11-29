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

namespace Lemonade\Admin\Editor\Lock;

use Lemonade\Admin\Http\AdminAuthorizationResponseHandler;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;

/**
 * Handles HTTP requests for editor lock
 */
final readonly class EditorLockController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $moduleAccess,
        private EditorLockManager $locks,
        private AdminAuthorizationResponseHandler $responses,
        private Responses $httpResponses,
    ) {}

    /**
     * Handles the release step in the administration HTTP flow
     */
    public function release(string $module, string $id): ResponseInterface
    {
        return $this->respond($module, $id);
    }

    /**
     * Handles the cleanup step in the administration HTTP flow
     */
    public function cleanup(): ResponseInterface
    {
        $this->locks->releaseAllForCurrentUser();

        return $this->httpResponses->json(['success' => true]);
    }

    /**
     * Handles the response step in the administration HTTP flow
     */
    private function respond(string $segment, string $id): ResponseInterface
    {
        try {
            $module = $this->routes->resolve($segment);
        } catch (\RuntimeException) {
            return $this->httpResponses->json([
                'success' => false,
                'error' => ['code' => AdminErrorCode::MODULE_NOT_FOUND->value],
            ], HttpStatusCode::NOT_FOUND->value);
        }
        if (!$this->moduleAccess->canAccess($module)) {
            return $this->httpResponses->json($this->responses->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value);
        }
        if ($this->locks->release($module->code(), $id)) {
            return $this->httpResponses->json(['success' => true]);
        }
        $owner = $this->locks->conflict($module->code(), $id);
        if ($owner !== null) {
            return $this->httpResponses->json(
                $this->responses->recordLockedPayload($owner),
                HttpStatusCode::CONFLICT->value,
            );
        }

        return $this->httpResponses->json(['success' => true]);
    }
}
