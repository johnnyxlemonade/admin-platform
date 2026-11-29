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

namespace Lemonade\Admin\DataGrid\Contract;

use Lemonade\Admin\DataGrid\DataGridDefinition;
use Lemonade\Admin\DataGrid\DataGridResult;
use Lemonade\Admin\DataGrid\Query\DataGridQuery;

/**
 * Defines the data source for the data table
 */
interface DataGridProviderInterface
{
    /**
     * Returns the data table definition
     */
    public function dataGridDefinition(): DataGridDefinition;

    /**
     * Returns the permissions required for the data table
     */
    public function permission(): string;

    /**
     * Executes a data table query
     */
    public function execute(DataGridQuery $query): DataGridResult;
}
