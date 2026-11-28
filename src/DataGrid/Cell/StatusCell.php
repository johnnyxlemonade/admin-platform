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
 * Zobrazuje stav v bunce tabulky
 */
final readonly class StatusCell implements DataGridCell
{
    /**
     * Vytvori stavovou bunku s volitelnym prekladovym klicem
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
     * Vrati text stavu
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Vrati vzhled stavu
     */
    public function variant(): StatusVariant
    {
        return $this->variant;
    }

    /**
     * Vrati volitelny prekladovy klic stavu
     */
    public function translationKey(): ?string
    {
        return $this->translationKey;
    }
}
