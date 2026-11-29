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
 * Provides data for displaying the data table module
 */
final readonly class DataGridIndexViewModel
{
    /**
     * Creates the data for the grid page, including text and an optional primary action
     */
    public function __construct(
        private string $moduleCode,
        private string $title,
        private ?string $description,
        private string $endpoint,
        private DataGridDefinition $definition,
        private ?DataGridPrimaryAction $primaryAction,
        private string $loadingText,
        private string $emptyText,
        private string $errorText,
        private ?string $gridClass = null,
        private ?string $translationGroup = null,
        private bool $translateTitle = true,
    ) {}

    /**
     * Returns the grid module code
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the grid page title
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns an optional description for the grid page
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Returns the DataGrid transport endpoint
     */
    public function endpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * Returns the grid definition
     */
    public function definition(): DataGridDefinition
    {
        return $this->definition;
    }

    /**
     * Returns the optional primary action for the page
     */
    public function primaryAction(): ?DataGridPrimaryAction
    {
        return $this->primaryAction;
    }

    /**
     * Returns the loading text for the grid
     */
    public function loadingText(): string
    {
        return $this->loadingText;
    }

    /**
     * Returns the text for an empty grid
     */
    public function emptyText(): string
    {
        return $this->emptyText;
    }

    /**
     * Returns the grid error text
     */
    public function errorText(): string
    {
        return $this->errorText;
    }

    /**
     * Returns an optional CSS class for the grid
     */
    public function gridClass(): ?string
    {
        return $this->gridClass;
    }

    /**
     * Returns an optional translation group for the grid
     */
    public function translationGroup(): ?string
    {
        return $this->translationGroup;
    }

    /**
     * Determines whether the grid title is translated
     */
    public function translateTitle(): bool
    {
        return $this->translateTitle;
    }
}
