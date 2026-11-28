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

/**
 * Definuje zapis auditnich udalosti
 */
interface AuditLogWriterInterface
{
    /**
     * Zapise auditni udalost
     */
    public function record(DomainEvent $event, AuditActor $actor): void;
}
