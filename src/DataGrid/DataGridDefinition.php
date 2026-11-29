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

use InvalidArgumentException;
use Lemonade\Admin\DataGrid\Action\DataGridBulkActionDefinition;

/**
 * Configures columns, filters, and default behavior for the data table
 */
final readonly class DataGridDefinition
{
    /**
     * Creates a grid definition with its display and query rules
     *
     * @param list<DataGridColumnDefinition> $columns
     * @param list<DataGridFilterDefinition> $filters
     * @param list<DataGridBulkActionDefinition> $bulkActions
     */
    public function __construct(
        private string $id,
        private array $columns,
        private bool $searchEnabled,
        private array $filters,
        private ?string $defaultSortKey = null,
        private string $defaultSortDirection = 'asc',
        private int $defaultPageSize = 25,
        private int $maximumPageSize = 100,
        private string $defaultView = 'all',
        private bool $showAllView = true,
        private ?string $viewFilterKey = 'status',
        private array $bulkActions = [],
        private ?string $treeColumnKey = null,
        private bool $paginationEnabled = true,
    ) {
        $sortKeys = $this->sortKeys();
        if (count($sortKeys) !== count(array_filter(
            array_map(
                static fn(DataGridColumnDefinition $column): ?string => $column->sortKey(),
                $this->columns,
            ),
            static fn(?string $sortKey): bool => $sortKey !== null,
        ))) {
            throw new InvalidArgumentException('DataGrid sortable column sort keys must be unique.');
        }
        if ($sortKeys !== [] && !in_array($this->defaultSortKey, $sortKeys, true)) {
            throw new InvalidArgumentException('DataGrid default sort key must be declared by a sortable column.');
        }
        if ($sortKeys === [] && $this->defaultSortKey !== null) {
            throw new InvalidArgumentException('DataGrid without sortable columns cannot declare a default sort key.');
        }
        if (!in_array($this->defaultSortDirection, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException('DataGrid default sort direction must be asc or desc.');
        }
        if ($this->treeColumnKey !== null && !in_array($this->treeColumnKey, array_map(
            static fn(DataGridColumnDefinition $column): string => $column->key(),
            $this->columns,
        ), true)) {
            throw new InvalidArgumentException('DataGrid tree column must be declared by a column.');
        }
    }

    /**
     * Returns the grid identifier
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns the grid columns
     *
     * @return list<DataGridColumnDefinition>
     */
    public function columns(): array
    {
        return $this->columns;
    }

    /**
     * Determines whether the grid supports searching
     */
    public function searchEnabled(): bool
    {
        return $this->searchEnabled;
    }

    /**
     * Returns the grid filters
     *
     * @return list<DataGridFilterDefinition>
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * Returns the filter based on the key if it exists
     */
    public function filter(string $key): ?DataGridFilterDefinition
    {
        foreach ($this->filters as $filter) {
            if ($filter->key() === $key) {
                return $filter;
            }
        }

        return null;
    }

    /**
     * Returns the allowed sort keys
     *
     * @return list<string>
     */
    public function sortKeys(): array
    {
        return array_values(array_unique(array_filter(
            array_map(
                static fn(DataGridColumnDefinition $column): ?string => $column->sortKey(),
                $this->columns,
            ),
            static fn(?string $sortKey): bool => $sortKey !== null,
        )));
    }

    /**
     * Returns the default sort key
     */
    public function defaultSortKey(): ?string
    {
        return $this->defaultSortKey;
    }

    /**
     * Returns the default sort direction
     */
    public function defaultSortDirection(): string
    {
        return $this->defaultSortDirection;
    }

    /**
     * Returns the default page size
     */
    public function defaultPageSize(): int
    {
        return $this->defaultPageSize;
    }

    /**
     * Returns the maximum page size
     */
    public function maximumPageSize(): int
    {
        return $this->maximumPageSize;
    }

    /**
     * Returns the default view for the grid
     */
    public function defaultView(): string
    {
        return $this->defaultView;
    }

    /**
     * Determines whether the grid displays all records
     */
    public function showAllView(): bool
    {
        return $this->showAllView;
    }

    /**
     * Returns a filter whose values are displayed as canonical DataGrid views
     */
    public function viewFilter(): ?DataGridFilterDefinition
    {
        return $this->viewFilterKey === null ? null : $this->filter($this->viewFilterKey);
    }

    /**
     * Returns the bulk actions enabled for the grid
     *
     * @return list<DataGridBulkActionDefinition>
     */
    public function bulkActions(): array
    {
        return $this->bulkActions;
    }

    /**
     * Determines whether the grid displays row selection
     */
    public function selectionEnabled(): bool
    {
        return $this->bulkActions !== [];
    }

    /**
     * Returns a column displaying the hierarchy or null for the grid areas
     */
    public function treeColumnKey(): ?string
    {
        return $this->treeColumnKey;
    }

    /**
     * Determines whether the grid divides the results into separate pages
     */
    public function paginationEnabled(): bool
    {
        return $this->paginationEnabled;
    }
}
