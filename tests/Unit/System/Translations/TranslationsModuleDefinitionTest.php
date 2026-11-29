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

namespace Lemonade\Admin\Tests\Unit\System\Translations;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\System\Translations\TranslationsModuleDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the runtime override translation audit event declaration
 */
final class TranslationsModuleDefinitionTest extends TestCase
{
    public function testItDeclaresPresentationsForAllEmittedTranslationEvents(): void
    {
        $definitions = (new TranslationsModuleDefinition())->auditEventDefinitions();

        self::assertSame([
            'override_created',
            'override_updated',
            'override_removed',
        ], array_map(static fn(AuditEventDefinition $definition): string => $definition->suffix, $definitions));
    }
}
