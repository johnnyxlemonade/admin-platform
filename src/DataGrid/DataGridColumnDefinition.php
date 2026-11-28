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

namespace Lemonade\Admin\DataGrid;

/**
 * Nastavuje zobrazeni a razeni sloupce datove tabulky
 */
final readonly class DataGridColumnDefinition
{
    /**
     * Vytvori sloupec s prekladem a volitelnym razenim
     */
    public function __construct(
        private string $key,
        private string $translationKey,
        private ?string $sortKey = null,
        private ?string $class = null,
        private bool $configurable = false,
        private bool $visibleByDefault = true,
        private ?string $label = null,
    ) {}

    /**
     * Vrati klic sloupce
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Vrati prekladovy klic nazvu sloupce
     */
    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /**
     * Vrati volitelny klic razeni
     */
    public function sortKey(): ?string
    {
        return $this->sortKey;
    }

    /**
     * Vrati volitelnou CSS tridu sloupce
     */
    public function class(): ?string
    {
        return $this->class;
    }

    /**
     * Urci zda muze uzivatel menit viditelnost sloupce
     */
    public function configurable(): bool
    {
        return $this->configurable;
    }

    /**
     * Urci vychozi viditelnost konfigurovatelneho sloupce
     */
    public function visibleByDefault(): bool
    {
        return $this->visibleByDefault;
    }

    /**
     * Vraci vlastni nazev sloupce bez prekladu
     */
    public function label(): ?string
    {
        return $this->label;
    }
}
