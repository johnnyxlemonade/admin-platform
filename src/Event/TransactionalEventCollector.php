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
 * Sbira udalosti behem transakce
 */
final class TransactionalEventCollector
{
    /** @var list<DomainEvent> */
    private array $events = [];

    private bool $noOp = false;

    /**
     * Zaznamena udalost skutecne domenove mutace
     */
    public function record(DomainEvent $event): void
    {
        if ($this->noOp) {
            throw new \LogicException('A no-op transaction cannot record an audit event.');
        }

        $this->events[] = $event;
    }

    /**
     * Oznaci zamceny transakcni pokus jako skutecny no-op
     */
    public function noOp(): void
    {
        if ($this->events !== []) {
            throw new \LogicException('An audited mutation cannot be marked as a no-op.');
        }

        $this->noOp = true;
    }

    /**
     * Vrati zaznamenane domenove udalosti
     *
     * @return list<DomainEvent>
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * Rozpozna explicitne potvrzeny stav bez mutace
     */
    public function isNoOp(): bool
    {
        return $this->noOp;
    }
}
