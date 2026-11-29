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

namespace Lemonade\Admin\Audit;

use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Framework\Database\Database;

/**
 * Records events in the audit log
 */
final readonly class AuditLogService implements AuditLogWriterInterface
{
    public function __construct(private readonly Database $database) {}

    /**
     * Records an event and the involved actor within the same database transaction
     */
    public function record(DomainEvent $event, AuditActor $actor): void
    {
        $payload = json_encode($event->payload(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->database->statement(
            'INSERT INTO system_audit_log(event_code, module_code, entity_type, entity_key, actor_type, actor_key, actor_user_id, payload, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$event->code(), $event->moduleCode(), $event->entityType(), $event->entityKey(), $actor->type()->value, $actor->key(), $actor->userId(), $payload, date('Y-m-d H:i:s')],
        );
    }
}
