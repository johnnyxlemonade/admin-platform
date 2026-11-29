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

namespace Lemonade\Admin\Event;

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Audit\AuditLogWriterInterface;
use Lemonade\Framework\Database\Database;

/**
 * Processes events after a successful transaction completion
 */
final readonly class TransactionalEventProcessor
{
    public function __construct(
        private Database $database,
        private AuditLogWriterInterface $audit,
        private DomainEventDispatcher $dispatcher,
    ) {}

    /**
     * Persists audit events in the mutation transaction, then dispatches their secondary
     * side effects only after the transaction has committed.
     *
     * @template T
     * @param callable(TransactionalEventCollector):T $mutation
     * @return T
     */
    public function execute(AuditActor $actor, callable $mutation): mixed
    {
        /** @var array{result:T,events:list<DomainEvent>} $outcome */
        $outcome = $this->database->transaction(function () use ($actor, $mutation): array {
            $events = new TransactionalEventCollector();
            $result = $mutation($events);

            if ($events->events() === [] && !$events->isNoOp()) {
                throw new MissingAuditEventException('An audited operation must record at least one event.');
            }
            foreach ($events->events() as $event) {
                $this->audit->record($event, $actor);
            }

            return ['result' => $result, 'events' => $events->events()];
        });

        foreach ($outcome['events'] as $event) {
            $this->dispatcher->dispatch($event->withAuditActor($actor));
        }

        return $outcome['result'];
    }
}
