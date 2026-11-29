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

/**
 * Adds a domain-specific column and filter to the standard CMS query
 */
final readonly class CmsDataGridDefinition
{
    /**
     * Sets the domain projection and default registered sort key
     *
     * @param list<CmsDataGridColumn> $columns
     * @param list<CmsDataGridFilter> $filters
     */
    public function __construct(
        public array $columns = [],
        public array $filters = [],
        public string $defaultSort = 'publishedAt',
    ) {}
}
