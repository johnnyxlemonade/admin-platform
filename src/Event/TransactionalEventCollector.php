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

/**
 * Collects events during a transaction
 */
final class TransactionalEventCollector
{
    /** @var list<DomainEvent> */
    private array $events = [];

    private bool $noOp = false;

    /**
     * Records a domain mutation
     */
    public function record(DomainEvent $event): void
    {
        if ($this->noOp) {
            throw new \LogicException('A no-op transaction cannot record an audit event.');
        }

        $this->events[] = $event;
    }

    /**
     * Marks a locked transactional attempt as a genuine no-op
     */
    public function noOp(): void
    {
        if ($this->events !== []) {
            throw new \LogicException('An audited mutation cannot be marked as a no-op.');
        }

        $this->noOp = true;
    }

    /**
     * Returns the recorded domain events
     *
     * @return list<DomainEvent>
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * Recognizes explicitly confirmed state without modification
     */
    public function isNoOp(): bool
    {
        return $this->noOp;
    }
}
