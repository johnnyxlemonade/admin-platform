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
 * Displays the translated text in the cell
 */
final readonly class TranslationCell implements DataGridCell
{
    /**
     * Creates a cell with a translation key and a stored value
     */
    public function __construct(private string $translationKey, private string $value)
    {
        if ($translationKey === '') {
            throw new InvalidArgumentException('DataGrid translation key must not be empty.');
        }
    }

    /**
     * Returns the cell's translation key
     */
    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /**
     * Returns the cached cell value
     */
    public function value(): string
    {
        return $this->value;
    }
}
