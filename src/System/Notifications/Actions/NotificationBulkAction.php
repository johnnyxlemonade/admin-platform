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
use RuntimeException;

/**
 * Adapts a validated selection of management records for a bulk lifecycle operation
 */
abstract class NotificationBulkAction implements ModuleActionHandlerInterface
{
    private const int MAXIMUM_BATCH_SIZE = 100;

    /**
     * Sets the canonical lifecycle service for bulk updates
     */
    public function __construct(private readonly NotificationLifecycleService $notifications) {}

    /**
     * Verifies the selection and delegates to the lifecycle service for bulk updates
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult
    {
        unset($id);

        try {
            $ids = $this->ids($payload);
            $this->perform($ids);
        } catch (LocalActorRequiredException $exception) {
            throw new ModuleActionException(HttpStatusCode::FORBIDDEN, AdminErrorCode::LOCAL_ACTOR_REQUIRED, $exception->getMessage());
        } catch (RuntimeException $exception) {
            return ModuleActionResult::invalid(['_form' => $exception->getMessage()]);
        }

        return $this->result();
    }

    /**
     * Performs a specific lifecycle operation on the validated selection
     *
     * @param list<int> $ids
     */
    abstract protected function perform(array $ids): void;

    /**
     * Constructs a standard success response for the action transport
     */
    protected function result(): ModuleActionResult
    {
        return ModuleActionResult::success($this->messageKey());
    }

    /**
     * Determines the localized result of a specific action
     */
    abstract protected function messageKey(): string;

    /**
     * Exposes the canonical lifecycle service to descendants
     */
    protected function lifecycle(): NotificationLifecycleService
    {
        return $this->notifications;
    }

    /**
     * Normalizes the valid integer ID selected from the action payload
     *
     * @param array<string, mixed> $payload
     * @return list<int>
     */
    private function ids(array $payload): array
    {
        $ids = $payload['ids'] ?? null;
        if (!is_array($ids) || $ids === [] || count($ids) > self::MAXIMUM_BATCH_SIZE) {
            throw new RuntimeException('notifications.validation.bulk_ids_invalid');
        }

        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                throw new RuntimeException('notifications.validation.bulk_ids_invalid');
            }
        }
        if (count(array_unique($ids, SORT_REGULAR)) !== count($ids)) {
            throw new RuntimeException('notifications.validation.bulk_ids_invalid');
        }

        return array_values($ids);
    }
}
