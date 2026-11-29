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

namespace Lemonade\Admin\Http;

use Lemonade\Admin\Editor\Lock\EditorLockConflictMessage;
use Lemonade\Admin\Editor\Lock\EditorLockOwner;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Presentation\AdminPageRenderer;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\Session\Flash\FlashBagInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Creates HTTP responses for administrative scenarios
 */
final readonly class AdminResponseFactory
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminAuthorizationResponseHandler $authorization,
        private AdminPageRenderer $pages,
        private AdminUiLocale $locale,
        private TranslatorInterface $translator,
        private FlashBagInterface $flash,
        private UrlGenerator $urls,
        private Responses $responses,
    ) {}

    /**
     * Creates a redirect to the specified URL
     */
    public function redirect(string $destination, int $status = 302): ResponseInterface
    {
        return $this->responses->redirect($destination, $status);
    }

    /**
     * Returns a response for unauthorized access
     */
    public function authorizationDenied(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->authorization->wantsJson($request)) {
            return $this->responses->json($this->authorization->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value);
        }

        $this->authorization->flashForbidden($this->flash);

        return $this->responses->redirect($this->urls->route('admin.dashboard'));
    }

    /**
     * Returns a response for a record not found
     */
    public function recordNotFound(ServerRequestInterface $request, string $destination): ResponseInterface
    {
        if ($this->authorization->wantsJson($request)) {
            return $this->responses->json($this->authorization->recordNotFoundPayload(), HttpStatusCode::NOT_FOUND->value);
        }

        $this->authorization->flashRecordNotFound($this->flash);

        return $this->responses->redirect($destination);
    }

    /**
     * Returns a response for a record that is locked by another user
     */
    public function recordLocked(ServerRequestInterface $request, string $destination, ?EditorLockOwner $owner = null, ?EditorLockConflictMessage $message = null): ResponseInterface
    {
        if ($this->authorization->wantsJson($request)) {
            return $this->responses->json($this->authorization->recordLockedPayload($owner, $message), HttpStatusCode::CONFLICT->value);
        }

        $this->authorization->flashRecordLocked($this->flash, $owner, $message);

        return $this->responses->redirect($destination);
    }

    /**
     * Returns a response for a concurrent change conflict
     */
    public function recordConflict(ServerRequestInterface $request, string $destination): ResponseInterface
    {
        if ($this->authorization->wantsJson($request)) {
            return $this->responses->json($this->authorization->recordConflictPayload(), HttpStatusCode::CONFLICT->value);
        }

        $this->authorization->flashRecordConflict($this->flash);

        return $this->responses->redirect($destination);
    }

    /**
     * Returns a response for a not found administrative target
     */
    public function notFound(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->authorization->wantsJson($request) || strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest') {
            return $this->responses->json([
                'success' => false,
                'error' => [
                    'code' => AdminErrorCode::NOT_FOUND->value,
                    'messageKey' => 'admin.errors.not_found.title',
                ],
                'messageKey' => 'admin.errors.not_found.title',
            ], HttpStatusCode::NOT_FOUND->value);
        }

        $locale = $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', ''));

        return $this->pages->render('admin::errors.not-found', [
            'title' => $this->translator->get('admin.errors.not_found.title'),
            'locale' => $locale,
        ], HttpStatusCode::NOT_FOUND->value);
    }
}
