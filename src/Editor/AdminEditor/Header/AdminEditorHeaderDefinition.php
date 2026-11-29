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

use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorActionDefinition;

/**
 * Describes the immutable configuration of the admin editor header
 */
final readonly class AdminEditorHeaderDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<array{label:string,labelKey?:string,href?:string,current?:bool}> $breadcrumbs
     * @param list<AdminEditorActionDefinition> $actions
     * @param list<string> $metadata
     */
    public function __construct(
        private string $title,
        private ?string $titleKey = null,
        private ?string $description = null,
        private ?string $descriptionKey = null,
        private array $breadcrumbs = [],
        private array $actions = [],
        private array $metadata = [],
        private ?AdminEditorHeaderContextDefinition $context = null,
    ) {}

    /**
     * Processes the value of the title in the editor configuration
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Handles the value of the titleKey in the editor configuration
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }

    /**
     * Processes the value of the description in the editor configuration
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Handles the descriptionKey value in the editor configuration
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }

    /**
     * Handles the breadcrumb value in the editor configuration
     * @return list<array{label:string,labelKey?:string,href?:string,current?:bool}>
     */
    public function breadcrumbs(): array
    {
        return $this->breadcrumbs;
    }

    /**
     * Processes the `actions` value in the editor configuration
     * @return list<AdminEditorActionDefinition>
     */
    public function actions(): array
    {
        return $this->actions;
    }

    /**
     * Processes the metadata value in the editor configuration
     * @return list<string>
     */
    public function metadata(): array
    {
        return $this->metadata;
    }

    /**
     * Returns an optional context switch for the header
     */
    public function context(): ?AdminEditorHeaderContextDefinition
    {
        return $this->context;
    }
}
