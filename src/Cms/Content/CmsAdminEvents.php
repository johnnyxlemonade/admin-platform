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

namespace Lemonade\Admin\Cms\Content;

use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Cms\Content\CmsContentEvents;

/**
 * Passes CMS events to the standard Admin audit collector
 */
final readonly class CmsAdminEvents implements CmsContentEvents
{
    /**
     * Sets the collector for currently audited transactions
     */
    public function __construct(private TransactionalEventCollector $events) {}

    /**
     * Records the CMS event while preserving the module and entity identity
     *
     * @param array<string,mixed> $payload
     */
    public function record(string $event, string $moduleCode, string $entityType, int $entityId, array $payload = []): void
    {
        $this->events->record(new DomainEvent($event, $moduleCode, $entityType, (string) $entityId, $payload));
    }

    /**
     * Confirms that the transaction has not made any changes
     */
    public function noOp(): void
    {
        $this->events->noOp();
    }
}
