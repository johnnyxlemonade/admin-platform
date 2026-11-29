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
 * Configures the display and sorting of a data table column
 */
final readonly class DataGridColumnDefinition
{
    /**
     * Creates a column with a translation and optional sorting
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
     * Returns the column key
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the translation key for the column name
     */
    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /**
     * Returns an optional sorting key
     */
    public function sortKey(): ?string
    {
        return $this->sortKey;
    }

    /**
     * Returns an optional CSS class for the column
     */
    public function class(): ?string
    {
        return $this->class;
    }

    /**
     * Determines whether a user can modify the visibility of a column
     */
    public function configurable(): bool
    {
        return $this->configurable;
    }

    /**
     * Determines the default visibility of the configurable column
     */
    public function visibleByDefault(): bool
    {
        return $this->visibleByDefault;
    }

    /**
     * Returns the column's own name without translation
     */
    public function label(): ?string
    {
        return $this->label;
    }
}
