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

namespace Lemonade\Admin\Action;

use Lemonade\Admin\Action\Contract\ModuleActionAccessPolicyInterface;
use Lemonade\Admin\Action\Contract\ModuleActionLockBypassPolicyInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Editor\Lock\EditorLockManager;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Module\Exception\AdminModuleNotFoundException;
use Lemonade\Admin\Module\ModuleProviderResolver;
use Lemonade\Admin\Page\ModulePageRegistry;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;

/**
 * Verifies and executes registered admin actions for the module
 */
final readonly class ModuleActionDispatcher
{
    /**
     * Sets up the necessary services for authentication and execution of the action
     */
    public function __construct(
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $moduleAccess,
        private ModuleProviderResolver $providers,
        private AuthorizationService $authorization,
        private EditorLockManager $locks,
        private ModulePageRegistry $pages,
    ) {}

    /**
     * Verifies the module, permissions, and lock, then executes the requested action
     *
     * @param array<string, mixed> $request
     */
    public function dispatch(string $segment, ?int $id, array $request): ModuleActionResult
    {
        try {
            $module = $this->routes->resolve($segment);
        } catch (AdminModuleNotFoundException) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                'Module not found.',
            );
        }
        if (!$this->moduleAccess->canAccess($module)) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::PERMISSION_DENIED,
                'Permission denied.',
            );
        }
        $action = $request['action'] ?? null;
        if (!is_string($action) || !$this->providers->hasAction($module->code(), $action)) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::UNSUPPORTED_ACTION,
                'Module action not found.',
            );
        }
        $registered = $this->providers->action($module->code(), $action);
        $decision = $registered['handler'] instanceof ModuleActionAccessPolicyInterface
            ? $registered['handler']->accessDecision($id)
            : null;
        if ($decision !== true && ($decision === false || !$this->authorization->hasPermission($registered['definition']->permission()))) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::PERMISSION_DENIED,
                'Permission denied.',
            );
        }
        $payload = $request['payload'] ?? [];
        if (!is_array($payload)) {
            throw new ModuleActionException(
                HttpStatusCode::UNPROCESSABLE_ENTITY,
                AdminErrorCode::VALIDATION_FAILED,
                'Action payload must be an object.',
            );
        }

        $bypass = $registered['handler'] instanceof ModuleActionLockBypassPolicyInterface
            && $registered['handler']->canBypassForeignLock($id, $payload);
        if ($id !== null && !$bypass && !$this->locks->allowsAction($module->code(), (string) $id)) {
            throw new ModuleActionException(
                HttpStatusCode::CONFLICT,
                AdminErrorCode::LOCK_CONFLICT,
                'Record is locked by another user.',
                $this->locks->conflict($module->code(), (string) $id),
            );
        }

        $result = $registered['handler']->execute($id, $payload);
        if ($id === null && $action === 'create' && $result->successful() && $this->pages->hasEditor($module->code())) {
            $entityId = $result->data()['id'] ?? null;
            if (!is_int($entityId) && !is_numeric($entityId)) {
                throw new ModuleActionException(
                    HttpStatusCode::CONFLICT,
                    AdminErrorCode::LOCK_CONFLICT,
                    'Created record has no lockable identifier.',
                );
            }
            if (!$this->locks->acquire($module->code(), (string) $entityId)->acquired) {
                throw new ModuleActionException(
                    HttpStatusCode::CONFLICT,
                    AdminErrorCode::LOCK_CONFLICT,
                    'Created record could not be locked.',
                );
            }
        }

        return $result->withDefinitionDefaults($registered['definition']);
    }
}
