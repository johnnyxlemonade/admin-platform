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

namespace Lemonade\Admin\Notification;

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\Notification\Models\NotificationModel;
use RuntimeException;

/**
 * Handles the lifecycle or delivery of administrative notifications
 */
final readonly class NotificationLifecycleService
{
    /**
     * Configures the dependencies required for notification processing
     */
    public function __construct(
        private NotificationModel $notifications,
        private LocalActorGuard $actors,
        private TransactionalEventProcessor $events,
    ) {}

    /**
     * Handles the `activate` value for the notification
     */
    public function activate(int $id): void
    {
        $this->setActive($id, true);
    }

    /**
     * Handles the `deactivate` value for the notification
     */
    public function deactivate(int $id): void
    {
        $this->setActive($id, false);
    }

    /**
     * Handles the `delete` value for the notification
     */
    public function delete(int $id): void
    {
        $state = $this->state($id);
        if ($state['deleted_at'] !== null) {
            return;
        }
        $actor = $this->actor();
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $state): void {
            if (!$this->notifications->softDeleteNotification($id)) {
                throw new RuntimeException('notifications.validation.lifecycle_changed');
            }
            $events->record(new DomainEvent('system.notifications.deleted', 'system.notifications', 'notification', (string) $id, ['active' => (int) $state['active'] === 1]));
        });
    }

    /**
     * Handles the restore value for the notification
     */
    public function restore(int $id): void
    {
        $state = $this->state($id);
        if ($state['deleted_at'] === null) {
            return;
        }
        $actor = $this->actor();
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $state): void {
            if (!$this->notifications->restoreNotification($id)) {
                throw new RuntimeException('notifications.validation.lifecycle_changed');
            }
            $events->record(new DomainEvent('system.notifications.restored', 'system.notifications', 'notification', (string) $id, ['active' => (int) $state['active'] === 1]));
        });
    }

    /**
     * Handles the resetDisplay value for the notification
     */
    public function resetDisplay(int $id): void
    {
        $state = $this->state($id);
        if ($state['deleted_at'] !== null) {
            throw new RuntimeException('notifications.validation.deleted_cannot_reset_display');
        }
        $actor = $this->actor();
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id): void {
            $this->notifications->resetDisplayState($id);
            $events->record(new DomainEvent('system.notifications.display_reset', 'system.notifications', 'notification', (string) $id));
        });
    }

    /**
     * Handles the deactivateBatch value for the notification
     * @param list<int> $ids
     */
    public function deactivateBatch(array $ids): void
    {
        $this->events->execute(AuditActor::user($this->actor()->id()), function (TransactionalEventCollector $events) use ($ids): void {
            $this->statesForBatch($ids, static fn(array $state): bool => $state['deleted_at'] === null && (int) $state['active'] === 1);
            foreach ($ids as $id) {
                if (!$this->notifications->setActiveFromState($id, true, false)) {
                    throw new RuntimeException('notifications.validation.lifecycle_changed');
                }
                $events->record(new DomainEvent('system.notifications.deactivated', 'system.notifications', 'notification', (string) $id, ['active' => false]));
            }
        });
    }

    /**
     * Handles the deletebatch value for notifications
     * @param list<int> $ids
     */
    public function deleteBatch(array $ids): void
    {
        $this->events->execute(AuditActor::user($this->actor()->id()), function (TransactionalEventCollector $events) use ($ids): void {
            $states = $this->statesForBatch($ids, static fn(array $state): bool => $state['deleted_at'] === null);

            foreach ($ids as $id) {
                if (!$this->notifications->softDeleteNotification($id)) {
                    throw new RuntimeException('notifications.validation.lifecycle_changed');
                }

                $events->record(new DomainEvent('system.notifications.deleted', 'system.notifications', 'notification', (string) $id, ['active' => (int) $states[$id]['active'] === 1]));
            }
        });
    }

    /**
     * Handles the activateAndResetDisplayBatch value for the notification
     * @param list<int> $ids
     */
    public function activateAndResetDisplayBatch(array $ids): void
    {
        $this->events->execute(AuditActor::user($this->actor()->id()), function (TransactionalEventCollector $events) use ($ids): void {
            $this->statesForBatch($ids, static fn(array $state): bool => $state['deleted_at'] === null && (int) $state['active'] === 0);
            foreach ($ids as $id) {
                if (!$this->notifications->setActiveFromState($id, false, true)) {
                    throw new RuntimeException('notifications.validation.lifecycle_changed');
                }
                $this->notifications->resetDisplayState($id);
                $events->record(new DomainEvent('system.notifications.activated', 'system.notifications', 'notification', (string) $id, ['active' => true]));
                $events->record(new DomainEvent('system.notifications.display_reset', 'system.notifications', 'notification', (string) $id));
            }
        });
    }

    /**
     * Handles the resetDisplayBatch value for notifications
     * @param list<int> $ids
     */
    public function resetDisplayBatch(array $ids): void
    {
        $this->events->execute(AuditActor::user($this->actor()->id()), function (TransactionalEventCollector $events) use ($ids): void {
            $this->statesForBatch($ids, static fn(array $state): bool => $state['deleted_at'] === null && (int) $state['active'] === 1);
            foreach ($ids as $id) {
                $this->notifications->resetDisplayState($id);
                $events->record(new DomainEvent('system.notifications.display_reset', 'system.notifications', 'notification', (string) $id));
            }
        });
    }

    /**
     * Handles the restoreAsInactiveBatch value for notifications
     * @param list<int> $ids
     */
    public function restoreAsInactiveBatch(array $ids): void
    {
        $this->events->execute(AuditActor::user($this->actor()->id()), function (TransactionalEventCollector $events) use ($ids): void {
            $states = $this->statesForBatch($ids, static fn(array $state): bool => $state['deleted_at'] !== null);
            foreach ($ids as $id) {
                if (!$this->notifications->restoreNotification($id)) {
                    throw new RuntimeException('notifications.validation.lifecycle_changed');
                }
                if ((int) $states[$id]['active'] === 1 && !$this->notifications->setActiveFromState($id, true, false)) {
                    throw new RuntimeException('notifications.validation.lifecycle_changed');
                }
                $events->record(new DomainEvent('system.notifications.restored', 'system.notifications', 'notification', (string) $id, ['active' => false]));
            }
        });
    }

    /**
     * Processes the validateBulkSelection value for notifications
     * @param list<int> $ids
     */
    public function validateBulkSelection(array $ids): void
    {
        $this->statesForBatch($ids, static fn(array $state): bool => true);
    }

    /**
     * Handles the `setactive` value for the notification
     */
    private function setActive(int $id, bool $active): void
    {
        $state = $this->state($id);
        if ($state['deleted_at'] !== null) {
            throw new RuntimeException('notifications.validation.deleted_cannot_change');
        }
        if ((int) $state['active'] === ($active ? 1 : 0)) {
            return;
        }
        $actor = $this->actor();
        $eventCode = $active ? 'system.notifications.activated' : 'system.notifications.deactivated';
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $active, $eventCode): void {
            if (!$this->notifications->setActive($id, $active)) {
                throw new RuntimeException('notifications.validation.lifecycle_changed');
            }
            $events->record(new DomainEvent($eventCode, 'system.notifications', 'notification', (string) $id, ['active' => $active]));
        });
    }

    /**
     * Handles the state value for the notification
     * @return array{id:int,active:int,deleted_at:string|null}
     */
    private function state(int $id): array
    {
        $state = $this->notifications->lifecycleState($id);
        if ($state === null) {
            throw new RuntimeException('notifications.validation.not_found');
        }

        return $state;
    }

    /**
     * Processes the statesforbatch value for notifications
     * @param list<int> $ids
     * @param callable(array{id:int,active:int,deleted_at:string|null}):bool $valid
     * @return array<int, array{id:int,active:int,deleted_at:string|null}>
     */
    private function statesForBatch(array $ids, callable $valid): array
    {
        $states = $this->notifications->lifecycleStates($ids);
        if (count($states) !== count($ids)) {
            throw new RuntimeException('notifications.validation.not_found');
        }
        foreach ($ids as $id) {
            $state = $states[$id] ?? null;
            if ($state === null || !$valid($state)) {
                throw new RuntimeException('notifications.validation.lifecycle_changed');
            }
        }

        return $states;
    }

    /**
     * Handles the actor value for notifications
     */
    private function actor(): \Lemonade\Admin\Auth\AuthenticatedUser
    {
        return $this->actors->requireLocalUser();
    }
}
