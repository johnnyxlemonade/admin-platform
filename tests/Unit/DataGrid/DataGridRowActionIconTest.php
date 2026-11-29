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

namespace Lemonade\Admin\Tests\Unit\DataGrid;

use Lemonade\Admin\DataGrid\Action\DataGridRowActionIcon;
use Lemonade\Admin\Icon\AdminIcon;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the shared action icons for a DataGrid row
 */
final class DataGridRowActionIconTest extends TestCase
{
    /**
     * Sort actions use directional icons
     */
    public function testMoveActionsUseDirectionalIcons(): void
    {
        self::assertSame(AdminIcon::ArrowUp, DataGridRowActionIcon::forKey('move-up'));
        self::assertSame(AdminIcon::ArrowDown, DataGridRowActionIcon::forKey('move-down'));
    }
}
