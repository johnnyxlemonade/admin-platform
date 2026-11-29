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

use Lemonade\Admin\Auth\AuthPageRenderer;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Localization\ClientTranslationVersion;
use Lemonade\Admin\Presentation\AdminBranding;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Localization\TranslatorInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for the forgot password functionality
 */
final readonly class ForgotPasswordController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminUiLocale $uiLocale,
        private ClientTranslationVersion $translationVersion,
        private AuthPageRenderer $pages,
        private TranslatorInterface $translator,
        private AdminBranding $branding,
    ) {}

    /**
     * Handles the form step in the administration HTTP flow
     */
    public function form(ServerRequestInterface $request): ResponseInterface
    {
        $this->uiLocale->activate(
            (string) (new RequestData($request))->query('locale', ''),
            (string) (new RequestData($request))->cookie('lemonade_locale', ''),
        );

        return $this->page($request);
    }

    /**
     * Handles the submit step in the administration HTTP flow
     */
    public function submit(ServerRequestInterface $request): ResponseInterface
    {
        $requestData = new RequestData($request);
        $this->uiLocale->activate(null, (string) $requestData->cookie('lemonade_locale', ''));

        $email = trim((string) $requestData->post('email', ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->page($request, 'auth.forgot.errors.email', 'error', $email, HttpStatusCode::UNPROCESSABLE_ENTITY->value);
        }

        return $this->page($request, 'auth.forgot.unavailable', 'info', $email);
    }

    /**
     * Handles the 'page' step in the administration HTTP flow
     */
    private function page(
        ServerRequestInterface $request,
        ?string $messageKey = null,
        ?string $messageType = null,
        string $email = '',
        ?int $status = null,
    ): ResponseInterface {
        $status ??= HttpStatusCode::OK->value;
        return $this->pages->render('admin-auth::forgot-password', [
            'title' => $this->branding->applicationName() . ' – ' . $this->translator->get('auth.forgot.title'),
            'email' => $email,
            'locale' => $this->uiLocale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', '')),
            'messageKey' => $messageKey,
            'messageType' => $messageType,
            'clientTranslationVersion' => $this->translationVersion,
        ], $status);
    }
}
