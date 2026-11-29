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

namespace Lemonade\Admin\Action\Http\Controller;

use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionDispatcher;
use Lemonade\Admin\Http\AdminAuthorizationResponseHandler;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\Session\Flash\FlashBagInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for module actions
 */
final readonly class ModuleActionController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private ModuleActionDispatcher $actions,
        private AdminAuthorizationResponseHandler $authorizationResponses,
        private AdminUiLocale $locale,
        private TranslatorInterface $translator,
        private ModulePageRegistry $pages,
        private AdminModuleRouteResolver $routes,
        private Responses $responses,
        private UrlGenerator $urls,
        private FlashBagInterface $flash,
    ) {}

    /**
     * Handles the entity processing step in the administration HTTP flow
     */
    public function entity(string $module, int $id, ServerRequestInterface $request): ResponseInterface
    {
        return $this->respond($module, $id, $request);
    }

    /**
     * Creates a new record from request data
     */
    public function create(string $module, ServerRequestInterface $request): ResponseInterface
    {
        return $this->respond($module, null, $request);
    }

    /**
     * Handles the response step in the administration HTTP flow
     */
    private function respond(string $module, ?int $id, ServerRequestInterface $request): ResponseInterface
    {
        $this->locale->activate(null, (string) (new RequestData($request))->cookie('lemonade_locale', ''));
        try {
            $result = $this->actions->dispatch($module, $id, (new RequestData($request))->jsonPayload());
        } catch (ModuleActionException $exception) {
            if ($exception->status() === HttpStatusCode::FORBIDDEN->value) {
                if ($this->authorizationResponses->wantsJson($request)) {
                    $code = $exception->errorCode() === AdminErrorCode::LOCAL_ACTOR_REQUIRED->value
                        ? AdminErrorCode::LOCAL_ACTOR_REQUIRED
                        : AdminErrorCode::PERMISSION_DENIED;

                    return $this->responses->json($this->authorizationResponses->forbiddenPayload($code), HttpStatusCode::FORBIDDEN->value);
                }
                $this->authorizationResponses->flashForbidden($this->flash);

                return $this->responses->redirect($this->urls->route('admin.dashboard'));
            }
            if ($exception->statusCode() === HttpStatusCode::NOT_FOUND && $exception->error() === AdminErrorCode::NOT_FOUND) {
                return $this->responses->json($this->authorizationResponses->recordNotFoundPayload(), HttpStatusCode::NOT_FOUND->value);
            }
            if ($exception->statusCode() === HttpStatusCode::CONFLICT && $exception->error() === AdminErrorCode::LOCK_CONFLICT) {
                return $this->responses->json(
                    $this->authorizationResponses->moduleActionConflictPayload($exception),
                    HttpStatusCode::CONFLICT->value,
                );
            }
            return $this->responses->json(['success' => false, 'error' => ['code' => $exception->errorCode(), 'message' => $exception->getMessage()]], $exception->status());
        }
        if (!$result->successful()) {
            return $this->responses->json(['success' => false, 'errors' => $this->localizedErrors($result->errors()), 'input' => $result->input()], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
        }

        $data = $result->data();
        if ($id === null && isset($data['id']) && (int) $data['id'] > 0) {
            $entityId = (int) $data['id'];
            if ($this->pages->hasEditor($this->routes->resolve($module)->code())) {
                $data['editUrl'] ??= $this->urls->route($this->routeName($module, 'edit'), ['module' => $module, 'id' => $entityId]);
                $data['actionUrl'] ??= $this->urls->route($this->routeName($module, 'ajax.entity'), ['module' => $module, 'id' => $entityId]);
            } else {
                $data['successUrl'] ??= $this->urls->route($this->routeName($module, 'index'), ['module' => $module]);
            }
        }

        $messageKey = $result->messageKey();

        return $this->responses->json([
            'success' => true,
            'messageKey' => $messageKey,
            'message' => $messageKey === null ? null : $this->translator->get($messageKey),
            'data' => $data,
            'refreshGrid' => $result->refreshGrid(),
            'refreshPage' => $result->refreshPage(),
            'feedbackType' => $result->feedbackType(),
        ]);
    }

    /**
     * Handles the localizedErrors step in the administration HTTP flow
     * @param array<string, string> $errors
     * @return array<string, string>
     */
    private function localizedErrors(array $errors): array
    {
        return array_map(fn(string $error): string => $this->translator->get($error), $errors);
    }

    /**
     * Determines the transport route based on the ownership of the requested module
     */
    private function routeName(string $segment, string $action): string
    {
        return $this->routes->managementRouteName($segment, $action);
    }
}
