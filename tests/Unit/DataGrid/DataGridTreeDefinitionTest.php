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

use Lemonade\Admin\DataGrid\Cell\ScalarCell;
use Lemonade\Admin\DataGrid\DataGridColumnDefinition;
use Lemonade\Admin\DataGrid\DataGridDefinition;
use Lemonade\Admin\DataGrid\DataGridRowDefinition;
use Lemonade\Admin\DataGrid\DataGridTreeRowDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the minimum typed metadata for a hierarchical DataGrid
 */
final class DataGridTreeDefinitionTest extends TestCase
{
    /**
     * Transmits the tree column and parent row without modifying the cells
     */
    public function testSerializesTreeMetadata(): void
    {
        $definition = new DataGridDefinition(
            id: 'pages',
            columns: [new DataGridColumnDefinition('title', 'pages.title', 'title')],
            searchEnabled: true,
            filters: [],
            defaultSortKey: 'title',
            defaultSortDirection: 'asc',
            defaultPageSize: 100,
            maximumPageSize: 100,
            treeColumnKey: 'title',
            paginationEnabled: false,
        );
        $row = new DataGridRowDefinition(
            id: 12,
            cells: ['title' => new ScalarCell('Child')],
            tree: new DataGridTreeRowDefinition(7),
        );

        self::assertSame('title', $definition->treeColumnKey());
        self::assertFalse($definition->paginationEnabled());
        $serialized = $row->toArray();
        self::assertSame(['parentId' => 7], $serialized['tree'] ?? null);
    }
}
