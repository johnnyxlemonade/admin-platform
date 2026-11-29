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

use InvalidArgumentException;

/**
 * Displays the main and supplementary text on separate rows within the cell
 */
final readonly class StackedCell implements DataGridCell
{
    /**
     * Creates a cell with primary and secondary text, and an optional link
     */
    public function __construct(
        private string $value,
        private string $secondary,
        private ?string $url = null,
    ) {
        if ($url === '') {
            throw new InvalidArgumentException('DataGrid stacked URL must not be empty.');
        }
    }

    /**
     * Returns the main cell content
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns the secondary cell text
     */
    public function secondary(): string
    {
        return $this->secondary;
    }

    /**
     * Returns the optional primary text address
     */
    public function url(): ?string
    {
        return $this->url;
    }
}
