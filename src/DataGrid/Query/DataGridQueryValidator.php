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

use InvalidArgumentException;
use Lemonade\Admin\DataGrid\DataGridDefinition;

/**
 * Validates the parameters of the data table query
 */
final readonly class DataGridQueryValidator
{
    /**
     * Validates client input and generates a query based on the defined grid configuration
     *
     * @param array<string, mixed> $input
     */
    public function validate(DataGridDefinition $definition, array $input): DataGridQuery
    {
        $page = $this->integer($input['page'] ?? 1, 'page');
        $pageSize = $this->integer($input['pageSize'] ?? $definition->defaultPageSize(), 'pageSize');
        if ($page < 1 || $pageSize < 1 || $pageSize > $definition->maximumPageSize()) {
            throw new InvalidArgumentException('Invalid pagination.');
        }
        $sortKeys = $definition->sortKeys();
        $sortKey = '';
        $direction = '';
        if ($sortKeys !== []) {
            $requestedSortKey = (string) ($input['sort'] ?? '');
            $usesRequestedSort = in_array($requestedSortKey, $sortKeys, true);
            $sortKey = $usesRequestedSort ? $requestedSortKey : (string) $definition->defaultSortKey();
            $direction = $usesRequestedSort
                ? (string) ($input['direction'] ?? 'asc')
                : $definition->defaultSortDirection();
            if (!in_array($direction, ['asc', 'desc'], true)) {
                throw new InvalidArgumentException('Invalid sort direction.');
            }
        }
        $search = trim((string) ($input['q'] ?? ''));
        if (!$definition->searchEnabled() && $search !== '') {
            throw new InvalidArgumentException('Search is not supported.');
        }
        $filters = [];
        foreach ($definition->filters() as $filter) {
            $key = $filter->key();
            $value = trim((string) ($input[$key] ?? ''));
            if ($value === '') {
                continue;
            }
            if (!$filter->accepts($value)) {
                throw new InvalidArgumentException('Invalid filter: ' . $key . '.');
            }
            $filters[$key] = $value;
        }

        return new DataGridQuery(
            page: $page,
            pageSize: $pageSize,
            sortKey: $sortKey,
            sortDirection: $direction,
            search: $search,
            filters: $filters,
        );
    }

    /**
     * Converts the input to an integer or reports an invalid parameter
     */
    private function integer(mixed $value, string $name): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException('Invalid ' . $name . '.');
        }

        return (int) $value;
    }
}
