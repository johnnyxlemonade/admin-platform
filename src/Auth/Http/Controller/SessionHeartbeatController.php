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

namespace Lemonade\Admin\Auth\Http\Controller;

use Lemonade\Admin\Auth\AdminSessionState;
use Lemonade\Admin\Auth\AuthenticationService;
use Lemonade\Admin\Editor\Lock\EditorLockManager;
use Lemonade\Admin\Http\Middleware\AdminAuthenticationMiddleware;
use Lemonade\Framework\Http\HttpStatus;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;

/**
 * Handles explicit heartbeat for active administrative sessions
 */
final readonly class SessionHeartbeatController
{
    /**
     * Configures services for updating session idle activity
     */
    public function __construct(
        private AuthenticationService $authentication,
        private EditorLockManager $editorLocks,
        private Psr17Factory $responses,
    ) {}

    /**
     * Updates the idle activity timestamp for a session verified by the authentication middleware
     */
    public function heartbeat(): ResponseInterface
    {
        if (!$this->authentication->heartbeat()) {
            if ($this->authentication->sessionState() === AdminSessionState::LOCKED) {
                return AdminAuthenticationMiddleware::lockedApiResponse($this->responses);
            }

            return AdminAuthenticationMiddleware::unauthenticatedApiResponse($this->responses);
        }

        $this->editorLocks->heartbeatCurrentUser();

        return $this->responses->createResponse(HttpStatus::NO_CONTENT->value);
    }
}
