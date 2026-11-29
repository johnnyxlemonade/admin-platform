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

namespace Lemonade\Admin\Tests\Unit\System\Notifications;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\System\Notifications\NotificationsModuleDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the declaration of the notification management audit event
 */
final class NotificationsModuleDefinitionTest extends TestCase
{
    public function testItDeclaresPresentationsForAllEmittedNotificationEvents(): void
    {
        $definitions = (new NotificationsModuleDefinition())->auditEventDefinitions();

        self::assertSame([
            'published',
            'updated',
            'activated',
            'deactivated',
            'deleted',
            'restored',
            'display_reset',
        ], array_map(static fn(AuditEventDefinition $definition): string => $definition->suffix, $definitions));
    }
}
