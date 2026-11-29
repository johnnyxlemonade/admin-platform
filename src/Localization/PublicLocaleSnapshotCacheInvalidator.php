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

namespace Lemonade\Admin\Localization;

use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\DomainEventListenerInterface;

/**
 * Invalidates the public snapshot after a change to system languages commits
 */
final readonly class PublicLocaleSnapshotCacheInvalidator implements DomainEventListenerInterface
{
    /**
     * Sets the registry with a persistent public locale snapshot
     */
    public function __construct(private readonly LanguageRegistry $languages) {}

    /**
     * Invalidates the snapshot only for events that modify public locale semantics
     */
    public function handle(DomainEvent $event): void
    {
        if (!in_array($event->code(), [
            'system.languages.created',
            'system.languages.updated',
            'system.languages.enabled',
            'system.languages.disabled',
            'system.languages.default_changed',
        ], true)) {
            return;
        }

        $this->languages->forgetPublicLocaleSnapshot();
    }
}
