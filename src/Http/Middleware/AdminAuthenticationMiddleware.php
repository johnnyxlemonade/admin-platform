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

use Lemonade\Admin\Auth\AdminSessionState;
use Lemonade\Admin\Auth\AuthenticationService;
use Lemonade\Admin\Auth\InternalAdminDestination;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Authorization\PermissionSyncService;
use Lemonade\Admin\Editor\Lock\EditorLockManager;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Session\Contract\SessionInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Verifies the HTTP request before processing within the administration context
 */
final readonly class AdminAuthenticationMiddleware implements MiddlewareInterface
{
    private const string INTENDED_PATH = 'admin.auth.intended_path';

    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private CurrentPrincipalProviderInterface $currentPrincipal,
        private AuthenticationService $authentication,
        private SessionInterface $session,
        private Psr17Factory $responses,
        private AdminRoutingConfiguration $routing,
        private PermissionSyncService $permissions,
        private EditorLockManager $editorLocks,
    ) {}

    /**
     * Handles the `process` step in the HTTP administration flow
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $sessionState = $this->authentication->sessionState();
        if ($sessionState === AdminSessionState::ACTIVE && $this->currentPrincipal->currentUser() !== null) {
            if ($this->isDocumentNavigation($request)) {
                if (!$this->isEditorDocumentNavigation($request)) {
                    $this->editorLocks->releaseAllForCurrentUser();
                }
                $this->permissions->sync();
            }

            return $handler->handle($request);
        }

        if ($sessionState === AdminSessionState::LOCKED && $this->currentPrincipal->currentUser() !== null) {
            if (self::isApiRequest($request, $this->routing)) {
                return self::lockedApiResponse($this->responses);
            }

            return $this->responses->createResponse(302)->withHeader('Location', $this->routing->path('/session/lock') . '?return=' . rawurlencode($this->requestedPath($request)));
        }

        if (self::isApiRequest($request, $this->routing)) {
            return self::unauthenticatedApiResponse($this->responses);
        }

        $this->storeIntendedPath($request);

        return $this->responses->createResponse(302)->withHeader('Location', $this->routing->path('/login'));
    }

    /**
     * Recognizes a request that requires a JSON authentication contract
     */
    public static function isApiRequest(ServerRequestInterface $request, AdminRoutingConfiguration $routing): bool
    {
        return self::isApiPath($request->getUri()->getPath(), $routing) || self::isJsonRequest($request);
    }

    /**
     * Recognizes the canonical administration API or AJAX path
     */
    private static function isApiPath(string $path, AdminRoutingConfiguration $routing): bool
    {
        $basePath = preg_quote($routing->basePath, '#');

        return $path === $routing->path('/api')
            || str_starts_with($path, $routing->path('/api/'))
            || preg_match('#^' . $basePath . '/[^/]+/ajax(?:/|$)#D', $path) === 1;
    }

    /**
     * Recognizes JSON transport outside of the canonical API path
     */
    private static function isJsonRequest(ServerRequestInterface $request): bool
    {
        return str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('X-Requested-With'), 'XMLHttpRequest');
    }

    /**
     * Distinguishes a browser page transition from API, AJAX, upload, and background requests
     */
    private function isDocumentNavigation(ServerRequestInterface $request): bool
    {
        if (strtoupper($request->getMethod()) !== 'GET' || self::isApiRequest($request, $this->routing)) {
            return false;
        }

        $destination = strtolower($request->getHeaderLine('Sec-Fetch-Dest'));

        return $destination === 'document'
            || ($destination === '' && str_contains($request->getHeaderLine('Accept'), 'text/html'));
    }

    /**
     * Leaves the current resource lock in place until the requested editor replaces it
     */
    private function isEditorDocumentNavigation(ServerRequestInterface $request): bool
    {
        $path = $request->getUri()->getPath();
        if ($path === $this->routing->path('/system/users/profile')) {
            return true;
        }
        $basePath = preg_quote(rtrim($this->routing->basePath, '/'), '#');

        return preg_match('#^' . $basePath . '/(?:[^/]+/)?[^/]+/edit/[^/]+/?$#D', $path) === 1;
    }

    /**
     * Returns the secure path of the original Admin document request
     */
    private function requestedPath(ServerRequestInterface $request): string
    {
        $path = $request->getUri()->getPath();
        $query = $request->getUri()->getQuery();

        return $query === '' ? $path : $path . '?' . $query;
    }

    /**
     * Handles the `storeIntendedPath` step in the administration HTTP flow
     */
    private function storeIntendedPath(ServerRequestInterface $request): void
    {
        $destination = $this->requestedPath($request);
        if (InternalAdminDestination::isSafe($destination, $this->routing)) {
            $this->session->set(self::INTENDED_PATH, $destination);
        }
    }

    /**
     * Handles the `pullIntendedPath` step in the administration HTTP flow
     */
    public static function pullIntendedPath(SessionInterface $session, AdminRoutingConfiguration $routing): string
    {
        $path = $session->get(self::INTENDED_PATH);
        $session->remove(self::INTENDED_PATH);

        return InternalAdminDestination::isSafe($path, $routing) ? $path : $routing->basePath;
    }

    /**
     * Creates a shared JSON response for an unauthenticated Admin API request
     */
    public static function unauthenticatedApiResponse(Psr17Factory $responses): ResponseInterface
    {
        return $responses->createResponse(HttpStatusCode::UNAUTHORIZED->value)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($responses->createStream(json_encode([
                'error' => [
                    'code' => AdminErrorCode::UNAUTHENTICATED->value,
                    'message' => 'Authentication required.',
                ],
            ], JSON_THROW_ON_ERROR)));
    }

    /**
     * Creates a JSON response for a server-locked administrative session
     */
    public static function lockedApiResponse(Psr17Factory $responses): ResponseInterface
    {
        return $responses->createResponse(423)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($responses->createStream(json_encode([
                'error' => [
                    'code' => AdminErrorCode::SESSION_LOCKED->value,
                    'message' => 'Session is locked.',
                ],
            ], JSON_THROW_ON_ERROR)));
    }
}
