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
use Lemonade\Admin\Authorization\EffectivePermissionGroupViewModelFactory;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\System\Users\Exceptions\UserNotFoundException;
use Lemonade\Admin\System\Users\Exceptions\UserSafetyException;
use Lemonade\Admin\System\Users\Services\UserService;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;

/**
 * Creates a presentation preview of effective permissions for the selected user role
 */
final readonly class UsersPermissionPreviewAction implements ModuleActionHandlerInterface
{
    /**
     * Sets the user service and shared presenter permission group
     */
    public function __construct(
        private UserService $users,
        private EffectivePermissionGroupViewModelFactory $groups,
    ) {}

    /**
     * Returns a delegable permission preview or validation response without modifying the data
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        if ($id === null || !isset($payload['role']) || !is_numeric($payload['role'])) {
            return ModuleActionResult::invalid(['role' => 'users.validation.role_invalid']);
        }
        try {
            return ModuleActionResult::success(null, $this->users->permissionPreview($id, (int) $payload['role'], $this->groups));
        } catch (UserNotFoundException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                $exception->getMessage(),
            );
        } catch (UserSafetyException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->translationKey()]);
        }
    }
}
