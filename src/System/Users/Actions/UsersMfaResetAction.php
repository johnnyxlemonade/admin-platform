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

use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\System\Users\Exceptions\UserNotFoundException;
use Lemonade\Admin\System\Users\Exceptions\UserSafetyException;
use Lemonade\Admin\System\Users\Services\UserService;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Transforms the authorized MFA user reset into a shared action transport
 */
final readonly class UsersMfaResetAction implements ModuleActionHandlerInterface
{
    /**
     * Sets up the Users module and local actor guard
     */
    public function __construct(
        private UserService $users,
        private LocalActorGuard $actors,
    ) {}

    /**
     * Revoke the target user's credentials without displaying sensitive data
     *
     * @param array<string,mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($payload);
        if ($id === null) {
            throw new RuntimeException('An entity ID is required.');
        }
        try {
            $reset = $this->users->resetMfa($id, $this->actors->requireLocalUser());
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(HttpStatusCode::FORBIDDEN, AdminErrorCode::LOCAL_ACTOR_REQUIRED, $exception->getMessage());
        } catch (UserNotFoundException $exception) {
            throw new ModuleActionException(HttpStatusCode::NOT_FOUND, AdminErrorCode::NOT_FOUND, $exception->getMessage());
        } catch (UserSafetyException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->translationKey()]);
        }

        return $reset
            ? ModuleActionResult::success('users.actions.mfa_reset_success')
            : ModuleActionResult::info('users.actions.mfa_not_configured');
    }
}
