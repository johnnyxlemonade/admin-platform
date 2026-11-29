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

namespace Lemonade\Admin\System\Notifications\Actions;

use Lemonade\Admin\Action\Contract\ModuleActionHandlerInterface;
use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Action\ModuleActionResult;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Identity\LocalActorRequiredException;
use Lemonade\Admin\Notification\NotificationLifecycleService;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;

/**
 * Adapts individual management actions to the canonical notification lifecycle
 */
abstract class NotificationLifecycleAction implements ModuleActionHandlerInterface
{
    /**
     * Sets the canonical lifecycle service
     */
    public function __construct(private readonly NotificationLifecycleService $notifications) {}

    /**
     * Delegates lifecycle mutations and maps their rejections to an action result
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($payload);
        if ($id === null) {
            throw new ModuleActionException(
                HttpStatusCode::NOT_FOUND,
                AdminErrorCode::NOT_FOUND,
                'Notification not found.',
            );
        }
        try {
            $this->mutate($id);
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(
                HttpStatusCode::FORBIDDEN,
                AdminErrorCode::LOCAL_ACTOR_REQUIRED,
                $exception->getMessage(),
            );
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'notifications.validation.not_found') {
                throw new ModuleActionException(
                    HttpStatusCode::NOT_FOUND,
                    AdminErrorCode::NOT_FOUND,
                    $exception->getMessage(),
                );
            }

            return ModuleActionResult::invalid(['_form' => $exception->getMessage()]);
        }

        return ModuleActionResult::success($this->messageKey());
    }

    /**
     * Performs the lifecycle operation defined by a specific subclass
     */
    abstract protected function mutate(int $id): void;

    /**
     * Determines the localized result of a specific lifecycle action
     */
    abstract protected function messageKey(): string;

    /**
     * Exposes the canonical lifecycle service to descendants
     */
    protected function lifecycle(): NotificationLifecycleService
    {
        return $this->notifications;
    }
}
