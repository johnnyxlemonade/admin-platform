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

/**
 * Displays one page of query results
 *
 * @template TRow
 */
final readonly class QueryPage
{
    /**
     * Generates a paginated result from a generic query
     *
     * @param list<TRow> $items
     */
    public function __construct(
        private array $items,
        private int $page,
        private int $perPage,
        private int $total,
    ) {
        if ($page < 1) {
            throw new InvalidArgumentException('Page must be at least 1.');
        }
        if ($perPage < 1) {
            throw new InvalidArgumentException('Per-page value must be at least 1.');
        }
        if ($total < 0) {
            throw new InvalidArgumentException('Total must not be negative.');
        }
    }

    /**
     * Returns the rows of the current page
     *
     * @return list<TRow>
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
