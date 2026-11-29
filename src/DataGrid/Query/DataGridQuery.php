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

namespace Lemonade\Admin\DataGrid\Query;

/**
 * Configures pagination, sorting, and filtering for the data table query
 */
final readonly class DataGridQuery
{
    /**
     * Creates a query with validated pagination, sorting, and filtering
     *
     * @param array<string, string> $filters
     */
    public function __construct(
        private int $page,
        private int $pageSize,
        private string $sortKey,
        private string $sortDirection,
        private string $search,
        private array $filters,
    ) {}

    /**
     * Returns the requested page number
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * Returns the number of rows per page
     */
    public function pageSize(): int
    {
        return $this->pageSize;
    }

    /**
     * Returns the sorting key
     */
    public function sortKey(): string
    {
        return $this->sortKey;
    }

    /**
     * Returns the sort direction
     */
    public function sortDirection(): string
    {
        return $this->sortDirection;
    }

    /**
     * Returns the searched text
     */
    public function search(): string
    {
        return $this->search;
    }

    /**
     * Returns the active query filters
     *
     * @return array<string, string>
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * Returns the filter value based on the key
     */
    public function filter(string $key): ?string
    {
        return $this->filters[$key] ?? null;
    }
}
