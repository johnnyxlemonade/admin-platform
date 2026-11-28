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

namespace Lemonade\Admin\Tests\Unit\System\Languages;

use Lemonade\Admin\System\Languages\Editor\LanguageEditorDraft;
use PHPUnit\Framework\TestCase;

final class LanguageEditorDraftTest extends TestCase
{
    public function testItProvidesTheTypedInactiveCreateDefaults(): void
    {
        self::assertSame([
            'id' => null,
            'code' => '',
            'name' => '',
            'enabled' => 0,
            'is_default' => 0,
            'sort_order' => 0,
        ], (new LanguageEditorDraft())->values());
    }
}
