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
 * Displays a simple cell value
 */
final readonly class ScalarCell implements DataGridCell
{
    /**
     * Creates a scalar value for the cell
     */
    public function __construct(private string|int $value) {}

    /**
     * Returns the scalar value of the cell
     */
    public function value(): string|int
    {
        return $this->value;
    }
}
