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

namespace Lemonade\Admin\Editor\AdminEditor\Header;

/**
 * Popisuje jednu navigacni volbu kontextu v hlavicce editoru
 */
final readonly class AdminEditorHeaderContextItem
{
    /**
     * Nastavuje navigaci, aktivni stav a doplnkovy text volby
     */
    public function __construct(
        private string $label,
        private string $href,
        private bool $active = false,
        private ?string $secondary = null,
        private ?string $code = null,
        private ?bool $translationExists = null,
    ) {}

    /**
     * Vrati zobrazovany nazev volby
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Vrati interni cil navigace volby
     */
    public function href(): string
    {
        return $this->href;
    }

    /**
     * Urci aktivni volbu kontextu
     */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Vrati volitelny doplnkovy stav volby
     */
    public function secondary(): ?string
    {
        return $this->secondary;
    }

    /**
     * Vrati kratky kod zobrazovaneho jazyka
     */
    public function code(): ?string
    {
        return $this->code;
    }

    /**
     * Urci, zda ma jazyk jiz ulozenou content mutaci
     */
    public function translationExists(): ?bool
    {
        return $this->translationExists;
    }
}
