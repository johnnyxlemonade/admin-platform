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

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Audit\AuditLogWriterInterface;
use Lemonade\Admin\Auth\AdminSessionState;
use Lemonade\Admin\Auth\AuthenticationService;
use Lemonade\Admin\Auth\AuthenticationThrottler;
use Lemonade\Admin\Auth\AuthPageRenderer;
use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Auth\Oidc\OidcAuthenticationService;
use Lemonade\Admin\Auth\Oidc\OidcProtocolException;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Localization\ClientTranslationVersion;
use Lemonade\Admin\Presentation\AdminBranding;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus;
use Lemonade\Framework\Http\Response\Responses;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles the status and local unlocking of a locked admin session
 */
final readonly class SessionLockController
{
    /**
     * Sets up dependencies for the locked session state and its permitted unlocking
     */
    public function __construct(
        private AuthenticationService $authentication,
        private CurrentUserProvider $currentUser,
        private AuthenticationThrottler $throttler,
        private AuditLogWriterInterface $audit,
        private Responses $responses,
        private Psr17Factory $psr17,
        private OidcAuthenticationService $oidc,
        private AuthPageRenderer $pages,
        private AdminUiLocale $uiLocale,
        private ClientTranslationVersion $translationVersion,
        private AdminBranding $branding,
        private AdminRoutingConfiguration $routing,
    ) {}

    /**
     * Returns the status of the locked session and the requested method for unlocking it
     */
    public function status(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->authentication->sessionState() === AdminSessionState::LOCKED) {
            return $this->responses->json([
                'error' => ['code' => AdminErrorCode::SESSION_LOCKED->value],
                'unlock' => $this->authentication->oidcLogoutContext() === null ? 'local' : 'oidc',
                'retryAfterSeconds' => $this->retryAfterSeconds($request),
            ], 423);
        }

        return $this->psr17->createResponse(HttpStatus::NO_CONTENT->value);
    }

    /**
     * Renders a separate screen for locked document requests
     */
    public function screen(ServerRequestInterface $request): ResponseInterface
    {
        $return = (string) (new RequestData($request))->query('return', '');
        $destination = \Lemonade\Admin\Auth\InternalAdminDestination::isSafe($return, $this->routing) ? $return : $this->routing->basePath;
        if ($this->authentication->sessionState() === AdminSessionState::ACTIVE) {
            return $this->responses->redirect($destination);
        }

        return $this->pages->render('admin-auth::session-lock', [
            'title' => $this->branding->applicationName() . ' – Session locked',
            'locale' => $this->uiLocale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', '')),
            'clientTranslationVersion' => $this->translationVersion,
            'returnUrl' => $destination,
            'oidc' => $this->authentication->oidcLogoutContext() !== null,
            'retryAfterSeconds' => $this->retryAfterSeconds($request),
        ]);
    }

    /**
     * Verifies the local password for a locked session and preserves the failure audit limit
     */
    public function unlock(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->authentication->oidcLogoutContext() !== null) {
            return $this->responses->json(['error' => ['code' => 'session_unlock_provider_required']], HttpStatus::UNPROCESSABLE_ENTITY->value);
        }

        $user = $this->currentUser->currentUser();
        if ($user === null || $this->authentication->sessionState() !== AdminSessionState::LOCKED) {
            return $this->responses->json(['error' => ['code' => AdminErrorCode::SESSION_UNLOCK_INVALID->value]], HttpStatus::UNPROCESSABLE_ENTITY->value);
        }

        $limit = $this->throttler->loginStatus($request, $user->email());
        if (!$limit->allowed()) {
            return $this->throttledResponse($limit->retryAfterSeconds());
        }

        $password = (string) (new RequestData($request))->input('password', '');
        if ($this->authentication->authenticateLocal($user->email(), $password)->user()?->id() !== $user->id()) {
            $limit = $this->throttler->failedLogin($request, $user->email());
            if (!$limit->allowed()) {
                $this->auditFailure('system.authentication.session_unlock_throttled', 'rate_limited');

                return $this->throttledResponse($limit->retryAfterSeconds());
            }

            $this->auditFailure('system.authentication.session_unlock_failed', 'invalid_credentials');

            return $this->responses->json(['error' => ['code' => AdminErrorCode::SESSION_UNLOCK_INVALID->value]], HttpStatus::UNPROCESSABLE_ENTITY->value);
        }

        if (!$this->authentication->unlock()) {
            return $this->responses->json(['error' => ['code' => AdminErrorCode::SESSION_UNLOCK_INVALID->value]], HttpStatus::UNPROCESSABLE_ENTITY->value);
        }

        $this->throttler->clearLoginIdentity($user->email());

        return $this->responses->json(['success' => true]);
    }

    /**
     * Returns the remaining time for the local lock expiration without modifying the lock limit
     */
    private function retryAfterSeconds(ServerRequestInterface $request): int
    {
        if ($this->authentication->oidcLogoutContext() !== null) {
            return 0;
        }

        $user = $this->currentUser->currentUser();
        if ($user === null) {
            return 0;
        }

        $limit = $this->throttler->loginStatus($request, $user->email());

        return $limit->allowed() ? 0 : max(1, $limit->retryAfterSeconds());
    }

    /**
     * Returns a rate-limited response with a matching timestamp in both the header and the JSON contract
     */
    private function throttledResponse(int $retryAfterSeconds): ResponseInterface
    {
        $retryAfterSeconds = max(1, $retryAfterSeconds);

        return $this->responses->json([
            'error' => ['code' => 'throttled'],
            'retryAfterSeconds' => $retryAfterSeconds,
        ], HttpStatus::TOO_MANY_REQUESTS->value)
            ->withHeader('Retry-After', (string) $retryAfterSeconds);
    }

    /**
     * Redirects the popup to the OIDC re-authentication of the locked session
     */
    public function oidcUnlock(): ResponseInterface
    {
        try {
            return $this->responses->redirect($this->oidc->beginSessionUnlock());
        } catch (OidcProtocolException) {
            return $this->responses->json(['error' => ['code' => AdminErrorCode::SESSION_UNLOCK_INVALID->value]], HttpStatus::UNPROCESSABLE_ENTITY->value);
        }
    }

    /**
     * Records an anonymous session unlock failure without an identifier or password
     */
    private function auditFailure(string $eventCode, string $reason): void
    {
        $this->audit->record(
            new DomainEvent(
                $eventCode,
                'system.authentication',
                'authentication',
                'local',
                ['method' => 'local', 'reason' => $reason],
            ),
            AuditActor::anonymous('admin-auth'),
        );
    }
}
