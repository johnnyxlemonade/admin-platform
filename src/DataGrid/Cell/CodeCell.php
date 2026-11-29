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

namespace Lemonade\Admin\DataGrid\Cell;

/**
 * Displays the cell's code value
 */
final readonly class CodeCell implements DataGridCell
{
    /**
     * Creates the cell code value
     */
    public function __construct(private string $value) {}

    /**
     * Returns the cell's code value
     */
    public function value(): string
    {
        return $this->value;
    }
}
