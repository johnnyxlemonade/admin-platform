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

use InvalidArgumentException;

/**
 * Popisuje prepinani kontextu v hlavicce administracniho editoru
 */
final readonly class AdminEditorHeaderContextDefinition
{
    /**
     * Nastavuje nazev prepinace a dostupne navigacni volby
     *
     * @param list<AdminEditorHeaderContextItem> $items
     */
    public function __construct(
        private string $label,
        private array $items,
    ) {
        if (trim($label) === '') {
            throw new InvalidArgumentException('Header context label must not be empty.');
        }
        if ($items === []) {
            throw new InvalidArgumentException('Header context requires at least one item.');
        }
        foreach ($items as $item) {
            if (!$item instanceof AdminEditorHeaderContextItem) {
                throw new InvalidArgumentException('Header context items must be AdminEditorHeaderContextItem instances.');
            }
        }
    }

    /**
     * Vrati nazev prepinaneho kontextu
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Vrati navigacni volby prepinace
     *
     * @return list<AdminEditorHeaderContextItem>
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * Vrati pomer existujicich mutaci, pokud jej poskytuji vsechny volby
     *
     * @return array{existing:int,total:int}|null
     */
    public function translationCounts(): ?array
    {
        $existing = 0;
        foreach ($this->items as $item) {
            if ($item->translationExists() === null) {
                return null;
            }
            if ($item->translationExists()) {
                ++$existing;
            }
        }

        return ['existing' => $existing, 'total' => count($this->items)];
    }
}
