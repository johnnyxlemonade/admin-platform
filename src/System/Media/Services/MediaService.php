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

namespace Lemonade\Admin\System\Media\Services;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Admin\Presentation\Models\AdminFileModel;

/**
 * Provides read-only queries over the `system_file` catalog
 */
final readonly class MediaService
{
    public function __construct(
        private AdminFileModel $files,
    ) {}

    /**
     * Returns a single page from the database source
     *
     * @return QueryPage<array<string,mixed>>
     */
    public function listForDataGrid(DataGridQuery $query): QueryPage
    {
        return $this->files->listForManagement($query);
    }

    /**
     * Returns the values and usage from the canonical catalog for permitted filters
     *
     * @return list<array{module_code:string,usage:string}>
     */
    public function filterValues(): array
    {
        return $this->files->managementFilterValues();
    }
}
