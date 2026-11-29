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

use Lemonade\Admin\Event\DomainEventDispatcher;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers an audit record and domain event processing after commit
 */
final readonly class CoreAuditEventServiceProvider implements ServiceProviderInterface
{
    /**
     * Records the entire transaction pipeline for audited mutations
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(DomainEventDispatcher::class, DomainEventDispatcher::class);
        $container->transient(AuditLogWriterInterface::class, AuditLogService::class);
    }
}
