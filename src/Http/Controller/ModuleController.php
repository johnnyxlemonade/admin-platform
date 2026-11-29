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

namespace Lemonade\Admin\Http\Controller;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Exception\EditorRecordConflictException;
use Lemonade\Admin\Editor\Exception\EditorValidationException;
use Lemonade\Admin\Editor\Lock\EditorLockConflictMessageProviderInterface;
use Lemonade\Admin\Editor\Lock\EditorLockException;
use Lemonade\Admin\Editor\Lock\EditorLockManager;
use Lemonade\Admin\Http\AdminResponseFactory;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Module\Exception\AdminModuleNotFoundException;
use Lemonade\Admin\Module\ModuleProviderResolver;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\Presentation\AdminPageRenderer;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\Security\Csrf\CsrfTokenNames;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for a module
 */
final readonly class ModuleController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $moduleAccess,
        private ModuleProviderResolver $providers,
        private EditorDispatcher $editors,
        private EditorLockManager $locks,
        private AuthorizationService $authorization,
        private AdminUiLocale $locale,
        private TranslatorInterface $translator,
        private AdminResponseFactory $responses,
        private AdminPageRenderer $pages,
        private UrlGenerator $urls,
    ) {}

    /**
     * Retrieves or renders the data required by the administrative page
     */
    public function index(string $module, ServerRequestInterface $request): ResponseInterface
    {
        [$code, $locale, $allowed] = $this->module($module, $request);
        if ($code === null) {
            return $this->responses->notFound($request);
        }
        if (!$allowed) {
            return $this->responses->authorizationDenied($request);
        }
        if (!$this->providers->hasIndex($code)) {
            return $this->responses->notFound($request);
        }
        $provider = $this->providers->index($code);
        if (!$this->authorization->hasPermission($provider->indexPermission())) {
            return $this->responses->authorizationDenied($request);
        }
        return $this->render($provider->index($locale), activeModuleSegment: $module);
    }

    /**
     * Loads and renders the editor for the specified records
     */
    public function edit(string $module, int $id, ServerRequestInterface $request): ResponseInterface
    {
        return $this->editorPage($module, $id, $request);
    }

    /**
     * Creates a new record from request data
     */
    public function create(string $module, ServerRequestInterface $request): ResponseInterface
    {
        return $this->createPage($module, $request);
    }

    /**
     * Stores a new record from the request data
     */
    public function store(string $module, ServerRequestInterface $request): ResponseInterface
    {
        [$code, , $allowed] = $this->module($module, $request);
        if ($code === null) {
            return $this->responses->notFound($request);
        }
        if (!$allowed) {
            return $this->responses->authorizationDenied($request);
        }
        try {
            $outcome = $this->editors->create($code, $this->editorPayload($request));
        } catch (EditorCapabilityException $exception) {
            return $exception->statusCode() === HttpStatusCode::FORBIDDEN
                ? $this->responses->authorizationDenied($request)
                : $this->responses->notFound($request);
        } catch (EditorValidationException $exception) {
            return $this->createPage(
                $module,
                $request,
                ['_form' => $this->translator->get($exception->messageKey())],
                $this->safeInput($request),
                HttpStatusCode::UNPROCESSABLE_ENTITY->value,
            );
        } catch (LocalActorRequiredException) {
            return $this->responses->authorizationDenied($request);
        }
        if (!$outcome->isSaved()) {
            return $this->createPage(
                $module,
                $request,
                $outcome->validation()->errors(),
                $outcome->input(),
                HttpStatusCode::UNPROCESSABLE_ENTITY->value,
            );
        }
        $id = (int) ($outcome->result()->data()['id'] ?? 0);
        $editUrl = $outcome->result()->data()['editUrl'] ?? null;

        return $this->responses->redirect($id > 0 && $this->providers->hasEditorPage($code)
            ? (is_string($editUrl) ? $editUrl : $this->urls->route($this->routeName($module, 'edit'), ['module' => $module, 'id' => $id]))
            : $this->urls->route($this->routeName($module, 'index'), ['module' => $module]));
    }

    /**
     * Saves changes to existing records
     */
    public function update(string $module, int $id, ServerRequestInterface $request): ResponseInterface
    {
        [$code, , $allowed] = $this->module($module, $request);
        if ($code === null) {
            return $this->responses->notFound($request);
        }
        if (!$allowed) {
            return $this->responses->authorizationDenied($request);
        }
        try {
            $outcome = $this->editors->update($code, $id, $this->editorPayload($request));
        } catch (EditorValidationException $exception) {
            return $this->editorPage(
                $module,
                $id,
                $request,
                ['_form' => $this->translator->get($exception->messageKey())],
                $this->safeInput($request),
                HttpStatusCode::UNPROCESSABLE_ENTITY->value,
            );
        } catch (EditorEntityNotFoundException) {
            return $this->responses->recordNotFound($request, $this->moduleIndexDestination($module));
        } catch (EditorLockException) {
            return $this->responses->recordLocked($request, $this->moduleIndexDestination($module));
        } catch (EditorRecordConflictException) {
            return $this->responses->recordConflict($request, $this->urls->route($this->routeName($module, 'edit'), ['module' => $module, 'id' => $id]));
        } catch (EditorCapabilityException $exception) {
            return $exception->statusCode() === HttpStatusCode::FORBIDDEN
                ? $this->responses->authorizationDenied($request)
                : $this->responses->notFound($request);
        } catch (LocalActorRequiredException) {
            return $this->responses->authorizationDenied($request);
        }
        if (!$outcome->isSaved()) {
            return $this->editorPage(
                $module,
                $id,
                $request,
                $outcome->validation()->errors(),
                $outcome->input(),
                HttpStatusCode::UNPROCESSABLE_ENTITY->value,
            );
        }
        $this->locks->release($code, (string) $id);
        $editUrl = $outcome->result()->data()['editUrl'] ?? null;

        return $this->responses->redirect(is_string($editUrl)
            ? $editUrl
            : $this->urls->route($this->routeName($module, 'edit'), ['module' => $module, 'id' => $id]));
    }

    /**
     * Handles the editorPage step in the administration HTTP flow
     * @param array<string, string> $errors
     * @param array<string, mixed> $input
     */
    private function editorPage(string $module, int $id, ServerRequestInterface $request, array $errors = [], array $input = [], ?int $status = null): ResponseInterface
    {
        $status ??= HttpStatusCode::OK->value;
        [$code, $locale, $allowed] = $this->module($module, $request);
        if ($code === null || !$this->providers->hasEditorPage($code)) {
            return $this->responses->notFound($request);
        }
        if (!$allowed) {
            return $this->responses->authorizationDenied($request);
        }
        $pageProvider = $this->providers->editorPage($code);
        try {
            $editor = $this->editors->updateData($code, $id);
        } catch (EditorEntityNotFoundException) {
            return $this->responses->recordNotFound($request, $this->moduleIndexDestination($module));
        } catch (EditorCapabilityException $exception) {
            return $exception->statusCode() === HttpStatusCode::FORBIDDEN
                ? $this->responses->authorizationDenied($request)
                : $this->responses->notFound($request);
        }
        $acquisition = $this->locks->acquire($code, (string) $id);
        if (!$acquisition->acquired) {
            if ($this->editors->canBypassForeignLock($code, $id)) {
                try {
                    $page = $pageProvider->editor($editor, $errors, $input, $locale, $request->getQueryParams());
                } catch (EditorEntityNotFoundException) {
                    return $this->responses->recordNotFound($request, $this->moduleIndexDestination($module));
                }

                return $this->render($page, activeModuleSegment: $module);
            }
            $message = $acquisition->lockedBy !== null && $pageProvider instanceof EditorLockConflictMessageProviderInterface
                ? $pageProvider->editorOpenLockConflictMessage($id, $acquisition->lockedBy)
                : null;

            return $this->responses->recordLocked($request, $this->moduleIndexDestination($module), $acquisition->lockedBy, $message);
        }

        try {
            $page = $pageProvider->editor($editor, $errors, $input, $locale, $request->getQueryParams());
        } catch (EditorEntityNotFoundException) {
            return $this->responses->recordNotFound($request, $this->moduleIndexDestination($module));
        }

        return $this->render($page, $status, $module);
    }

    /**
     * Handles the createPage step in the administration HTTP flow
     * @param array<string, string> $errors
     * @param array<string, mixed> $input
     */
    private function createPage(string $module, ServerRequestInterface $request, array $errors = [], array $input = [], ?int $status = null): ResponseInterface
    {
        $status ??= HttpStatusCode::OK->value;
        [$code, $locale, $allowed] = $this->module($module, $request);
        if ($code === null || !$this->providers->hasEditorPage($code)) {
            return $this->responses->notFound($request);
        }
        if (!$allowed) {
            return $this->responses->authorizationDenied($request);
        }
        try {
            $editor = $this->editors->createData($code);
        } catch (EditorCapabilityException $exception) {
            return $exception->statusCode() === HttpStatusCode::FORBIDDEN
                ? $this->responses->authorizationDenied($request)
                : $this->responses->notFound($request);
        }

        try {
            $page = $this->providers->editorPage($code)->create($editor, $errors, $input, $locale, $request->getQueryParams());
        } catch (EditorEntityNotFoundException) {
            return $this->responses->notFound($request);
        }

        return $this->render($page, $status, $module);
    }

    /**
     * Handles the "module" step in the administration HTTP flow
     * @return array{0:string|null,1:string,2:bool}
     */
    private function module(string $segment, ServerRequestInterface $request): array
    {
        $locale = $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', ''));
        try {
            $definition = $this->routes->resolve($segment);
        } catch (AdminModuleNotFoundException) {
            return [null, $locale, false];
        }

        return [$definition->code(), $locale, $this->moduleAccess->canAccess($definition)];
    }

    /**
     * Handles the moduleindexdestination step in the administration HTTP flow
     */
    private function moduleIndexDestination(string $segment): string
    {
        try {
            return $this->urls->route(
                $this->routes->managementRouteName($segment, 'index'),
                ['module' => $segment],
            );
        } catch (AdminModuleNotFoundException) {
            return $this->urls->route('admin.dashboard');
        }
    }

    /**
     * Determines the transport route based on the ownership of the requested module
     */
    private function routeName(string $segment, string $action): string
    {
        return $this->routes->managementRouteName($segment, $action);
    }

    /**
     * Handles the render step in the HTTP administration flow
     */
    private function render(ModulePage $page, ?int $status = null, ?string $activeModuleSegment = null): ResponseInterface
    {
        $status ??= HttpStatusCode::OK->value;
        $data = ['title' => $page->title(), ...$page->data()];
        if ($activeModuleSegment !== null) {
            $data['activeAdminModule'] = $this->routes->metadata($activeModuleSegment);
        }

        return $this->pages->render($page->view(), $data, $status);
    }

    /**
     * Handles the safe input step in the administration HTTP flow
     * @return array<string, mixed>
     */
    private function safeInput(ServerRequestInterface $request): array
    {
        $input = $this->editorPayload($request);
        unset($input['local_password']);
        return $input;
    }

    /**
     * Returns the flattened editor data from the canonical action payload
     * @return array<string, mixed>
     */
    private function editorPayload(ServerRequestInterface $request): array
    {
        $payload = (new RequestData($request))->postAll();
        unset($payload[CsrfTokenNames::FORM_FIELD]);

        $editorPayload = $payload['payload'] ?? $payload;

        return is_array($editorPayload) ? $editorPayload : [];
    }
}
