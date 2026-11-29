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

use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Dispatches events upon transaction completion
 */
final class DomainEventDispatcher
{
    /** @var list<DomainEventListenerInterface> */
    private array $listeners = [];

    public function __construct(private readonly LoggerInterface $logger) {}

    public function listen(DomainEventListenerInterface $listener): void
    {
        $this->listeners[] = $listener;
    }

    public function dispatch(DomainEvent $event): void
    {
        foreach ($this->listeners as $listener) {
            try {
                $listener->handle($event);
            } catch (Throwable $exception) {
                $this->logger->error('Domain event listener failed after commit.', [
                    'event' => $event->code(),
                    'listener' => $listener::class,
                    'exception' => $exception,
                ]);
            }
        }
    }
}
