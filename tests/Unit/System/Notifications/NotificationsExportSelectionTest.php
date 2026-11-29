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

use Lemonade\Admin\System\Notifications\NotificationsExportSelection;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the form selection for notification export
 */
final class NotificationsExportSelectionTest extends TestCase
{
    /**
     * Verifies the acceptance of unique positive IDs
     */
    public function testItAcceptsUniquePositiveIds(): void
    {
        self::assertSame([3, 9], NotificationsExportSelection::fromInput(['3', '9'])?->ids());
    }

    /**
     * Verifies the rejection of a null or invalid selection
     */
    public function testItRejectsInvalidSelections(): void
    {
        foreach ([null, [], ['0'], ['-1'], ['a'], [3], ['3', '3'], array_fill(0, 101, '1')] as $input) {
            self::assertNull(NotificationsExportSelection::fromInput($input));
        }
    }
}
