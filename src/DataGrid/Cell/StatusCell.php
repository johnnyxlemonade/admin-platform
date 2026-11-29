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
 * Displays the status in the table cell
 */
final readonly class StatusCell implements DataGridCell
{
    /**
     * Creates a status cell with an optional translation key
     */
    public function __construct(
        private string $value,
        private StatusVariant $variant,
        private ?string $translationKey = null,
    ) {
        if ($translationKey === '') {
            throw new InvalidArgumentException('DataGrid status translation key must not be empty.');
        }
    }

    /**
     * Returns the status text
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns the status cell's appearance
     */
    public function variant(): StatusVariant
    {
        return $this->variant;
    }

    /**
     * Returns an optional translation key for the status
     */
    public function translationKey(): ?string
    {
        return $this->translationKey;
    }
}
