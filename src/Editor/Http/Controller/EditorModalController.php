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

namespace Lemonade\Admin\Editor\Http\Controller;

use Lemonade\Admin\Action\ModuleActionRegistry;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Lock\EditorModalLoader;
use Lemonade\Admin\Editor\Lock\EditorModalLockedException;
use Lemonade\Admin\Http\AdminAuthorizationResponseHandler;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Module\Exception\AdminModuleNotFoundException;
use Lemonade\Admin\Module\ModuleProviderResolver;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles shared JSON transport for the modal editor within the admin module
 */
final readonly class EditorModalController
{
    /**
     * Configures capability lookup, editor transport, and JSON rendering
     */
    public function __construct(
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $moduleAccess,
        private ModuleProviderResolver $providers,
        private ModuleActionRegistry $actions,
        private EditorDispatcher $editors,
        private EditorModalLoader $modalLoader,
        private AdminAuthorizationResponseHandler $authorizationResponses,
        private AdminUiLocale $locale,
        private ViewRendererInterface $views,
        private Responses $responses,
    ) {}

    /**
     * Loads the creation data and renders the modal editor for the specified module
     */
    public function create(string $module, ServerRequestInterface $request): ResponseInterface
    {
        [$moduleCode, $locale, $forbidden] = $this->modalCapability($module, $request);
        if ($moduleCode === null) {
            return $forbidden ? $this->forbidden() : $this->notFound();
        }
        if (!$this->actions->has($moduleCode, 'create')) {
            return $this->notFound();
        }

        try {
            $editor = $this->editors->createData($moduleCode);
        } catch (EditorCapabilityException $exception) {
            return $this->capabilityResponse($exception);
        }

        return $this->modalResponse($this->providers->modalEditor($moduleCode)->modalCreate($editor, $locale));
    }

    /**
     * Loads the locked record and renders the modal editor for the specified module
     */
    public function edit(string $module, int $id, ServerRequestInterface $request): ResponseInterface
    {
        [$moduleCode, $locale, $forbidden] = $this->modalCapability($module, $request);
        if ($moduleCode === null) {
            return $forbidden ? $this->forbidden() : $this->notFound();
        }
        if (!$this->actions->has($moduleCode, 'save')) {
            return $this->notFound();
        }

        try {
            $editor = $this->modalLoader->load($moduleCode, $id);
        } catch (EditorModalLockedException $exception) {
            return $this->responses->json($this->authorizationResponses->recordLockedPayload($exception->lockedBy()), HttpStatusCode::CONFLICT->value);
        } catch (EditorEntityNotFoundException) {
            return $this->notFound();
        } catch (EditorCapabilityException $exception) {
            return $this->capabilityResponse($exception);
        }

        return $this->modalResponse($this->providers->modalEditor($moduleCode)->modalEdit($editor, $locale));
    }

    /**
     * Verifies the route, lifecycle, access, and modal presentation capability
     *
     * @return array{0:string|null,1:string,2:bool}
     */
    private function modalCapability(string $module, ServerRequestInterface $request): array
    {
        try {
            $definition = $this->routes->resolve($module);
        } catch (AdminModuleNotFoundException) {
            return [null, '', false];
        }

        $moduleCode = $definition->code();
        if (!$this->providers->hasModalEditor($moduleCode)) {
            return [null, '', false];
        }
        if (!$this->moduleAccess->canAccess($definition)) {
            return [null, '', true];
        }

        return [$moduleCode, $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', '')), false];
    }

    /**
     * Returns a modal HTML response in a structured JSON format
     */
    private function modalResponse(ModulePage $page): ResponseInterface
    {
        return $this->responses->json([
            'success' => true,
            'modalHtml' => $this->views->content($page->view(), $page->data()),
        ]);
    }

    /**
     * Converts the editor's capability error into a canonical JSON response
     */
    private function capabilityResponse(EditorCapabilityException $exception): ResponseInterface
    {
        return $exception->status() === HttpStatusCode::FORBIDDEN->value
            ? $this->responses->json($this->authorizationResponses->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value)
            : $this->notFound();
    }

    /**
     * Returns the canonical JSON response for a non-existent modal target
     */
    private function notFound(): ResponseInterface
    {
        return $this->responses->json($this->authorizationResponses->recordNotFoundPayload(), HttpStatusCode::NOT_FOUND->value);
    }

    /**
     * Returns the canonical JSON response for denying access to the module
     */
    private function forbidden(): ResponseInterface
    {
        return $this->responses->json($this->authorizationResponses->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value);
    }
}
