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

namespace Lemonade\Admin\System\Users\Actions;

use Lemonade\Admin\Action\Contract\ModuleActionAccessPolicyInterface;
use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Contract\ModuleActionLockBypassPolicyInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Editor\Exception\EditorRecordConflictException;
use Lemonade\Admin\Editor\Exception\EditorValidationException;
use Lemonade\Admin\Editor\Lock\EditorLockException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\System\Users\Policies\UsersEditorAccessPolicy;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Saves user changes with self-service access and limited bypass of the editor lock
 */
final readonly class UsersEditorSaveAction implements ModuleActionHandlerInterface, ModuleActionAccessPolicyInterface, ModuleActionLockBypassPolicyInterface
{
    /**
     * Sets the editor dispatcher and the policy for narrow self-service exceptions
     */
    public function __construct(
        private EditorDispatcher $editors,
        private UsersEditorAccessPolicy $access,
    ) {}

    /**
     * Allows saving a custom profile outside the normal editor permissions
     */
    public function accessDecision(?int $id): ?bool
    {
        return $this->access->selfServiceDecision($id);
    }

    /**
     * Verifies whether the self-service payload can bypass a foreign editor lock
     *
     * @param array<string, mixed> $payload
     */
    public function canBypassForeignLock(?int $id, array $payload): bool
    {
        return $id !== null && $this->access->canSaveWithoutLock($id, $payload);
    }

    /**
     * Saves the editor and converts authorization, lock, and validation errors into an action response
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        if ($id === null) {
            throw new RuntimeException('An entity ID is required.');
        }
        try {
            $outcome = $this->editors->update('system.users', $id, $payload);
        } catch (EditorCapabilityException $exception) {
            throw new ModuleActionException(
                $exception->statusCode(),
                $exception->error(),
                $exception->getMessage(),
            );
        } catch (EditorEntityNotFoundException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                $exception->getMessage(),
            );
        } catch (EditorLockException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::CONFLICT,
                AdminErrorCode::LOCK_CONFLICT,
                $exception->getMessage(),
            );
        } catch (EditorRecordConflictException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::CONFLICT,
                AdminErrorCode::LOCK_CONFLICT,
                $exception->getMessage(),
                recordConflict: true,
            );
        } catch (EditorValidationException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->messageKey()]);
        }
        if (!$outcome->isSaved()) {
            return ModuleActionResult::invalid($outcome->validation()->errors(), $outcome->input());
        }

        return ModuleActionResult::success($outcome->result()->messageKey(), $outcome->result()->data(), false);
    }
}
