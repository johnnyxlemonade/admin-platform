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
 * Zobrazuje kodovou hodnotu bunky
 */
final readonly class CodeCell implements DataGridCell
{
    /**
     * Vytvori kodovou hodnotu bunky
     */
    public function __construct(private string $value) {}

    /**
     * Vrati kodovou hodnotu bunky
     */
    public function value(): string
    {
        return $this->value;
    }
}
