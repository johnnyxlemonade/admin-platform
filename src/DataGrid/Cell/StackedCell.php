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
 * Zobrazuje hlavni a doplnkovy text na samostatnych radcich bunky
 */
final readonly class StackedCell implements DataGridCell
{
    /**
     * Vytvori bunku s hlavnim, doplnkovym textem a volitelnym odkazem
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
     * Vrati hlavni text bunky
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Vrati doplnkovy text bunky
     */
    public function secondary(): string
    {
        return $this->secondary;
    }

    /**
     * Vrati volitelnou adresu primarniho textu
     */
    public function url(): ?string
    {
        return $this->url;
    }
}
