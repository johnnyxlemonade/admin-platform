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

namespace Lemonade\Admin\System\Roles\Actions;

use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\System\Roles\Exceptions\RoleAuthorizationException;
use Lemonade\Admin\System\Roles\Exceptions\RoleNotFoundException;
use Lemonade\Admin\System\Roles\Services\RoleService;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;

/**
 * Converts the response of a soft-deleted role restoration action to a shared action response
 */
final readonly class RolesRestoreAction implements ModuleActionHandlerInterface
{
    /**
     * Sets the service owner for the restore invariant role
     */
    public function __construct(private readonly RoleService $roles) {}

    /**
     * Delegates the restoration process to the service and translates domain-specific rejections for the Admin transport
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($payload);
        if ($id === null) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                'Role not found.',
            );
        }
        try {
            $this->roles->restore($id);
        } catch (RoleNotFoundException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                $exception->getMessage(),
            );
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::LOCAL_ACTOR_REQUIRED,
                $exception->getMessage(),
            );
        } catch (RoleAuthorizationException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::PERMISSION_DENIED,
                $exception->getMessage(),
            );
        } catch (\RuntimeException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->getMessage()]);
        }

        return ModuleActionResult::success('roles.actions.restored');
    }
}
