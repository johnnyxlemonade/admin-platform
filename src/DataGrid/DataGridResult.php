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

namespace Lemonade\Admin\DataGrid;

/**
 * Provides a paginated result of a data table query
 */
final readonly class DataGridResult
{
    /**
     * Creates a paginated result with rows and the number of records
     *
     * @param list<DataGridRowDefinition> $items
     */
    public function __construct(
        private array $items,
        private int $page,
        private int $perPage,
        private int $total,
    ) {}

    /**
     * Returns the rows of the current page
     *
     * @return list<DataGridRowDefinition>
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * Returns the current page number
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * Returns the number of rows per page
     */
    public function perPage(): int
    {
        return $this->perPage;
    }

    /**
     * Returns the total number of records
     */
    public function total(): int
    {
        return $this->total;
    }
}
