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
 * Zobrazuje jednoduchou hodnotu bunky
 */
final readonly class ScalarCell implements DataGridCell
{
    /**
     * Vytvori skalarni hodnotu bunky
     */
    public function __construct(private string|int $value) {}

    /**
     * Vrati skalarni hodnotu bunky
     */
    public function value(): string|int
    {
        return $this->value;
    }
}
