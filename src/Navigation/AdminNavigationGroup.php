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

namespace Lemonade\Admin\Navigation;

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Predstavuje skupinu serazenych polozek navigace
 */
final readonly class AdminNavigationGroup implements AdminNavigationEntryInterface
{
    /**
     * Nastavuje hodnoty potrebne pro zobrazeni navigace
     * @param list<AdminNavigationItem> $items
     */
    public function __construct(
        private string $key,
        private int $order,
        private string $code,
        private string $label,
        private string $labelKey,
        private AdminIcon $icon,
        private array $items,
    ) {}

    /**
     * Vraci stabilni klic polozky navigace
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Vraci poradi polozky nebo skupiny navigace
     */
    public function order(): int
    {
        return $this->order;
    }

    /**
     * Vraci kod skupiny navigace
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Vraci zobrazeny popisek navigace
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Vraci lokalizacni klic popisku navigace
     */
    public function labelKey(): string
    {
        return $this->labelKey;
    }

    /**
     * Vraci ikonu pouzitou v navigaci
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }

    /**
     * Vraci serazene a autorizovane polozky navigace
     * @return list<AdminNavigationItem>
     */
    public function items(): array
    {
        return $this->items;
    }
}
