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

namespace Lemonade\Admin\Editor\AdminEditor\Layout;

use InvalidArgumentException;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorBlock;

/**
 * Processes the data required for the administrative editor
 */
final readonly class FieldGroupBlock implements AdminEditorBlock
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<FieldColumn> $columns
     */
    public function __construct(private array $columns)
    {
        if ($columns === []) {
            throw new InvalidArgumentException('Field group must contain at least one FieldColumn.');
        }
        foreach ($columns as $column) {
            if (!$column instanceof FieldColumn) {
                throw new InvalidArgumentException('Field group must contain FieldColumn instances.');
            }
        }
    }

    /**
     * Processes the `columns` value in the editor configuration
     * @return list<FieldColumn>
     */
    public function columns(): array
    {
        return $this->columns;
    }
}
