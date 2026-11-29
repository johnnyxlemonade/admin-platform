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

namespace Lemonade\Admin\Cms\Content;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Framework\Database\QueryBuilder;

/**
 * Connects a unique relational projection before shared CMS page rendering
 */
interface CmsDataGridProjection
{
    /**
     * Expands the query without changing the number of rows returned from a single CMS record
     */
    public function apply(QueryBuilder $builder, DataGridQuery $query): QueryBuilder;

    /**
     * Returns an explicit whitelist of SQL columns for sorting
     *
     * @return array<string,string>
     */
    public function sorts(): array;
}
