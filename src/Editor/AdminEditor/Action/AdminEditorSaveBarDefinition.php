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

namespace Lemonade\Admin\Editor\AdminEditor\Action;

/**
 * Describes the immutable configuration of the admin editor save bar
 */
final readonly class AdminEditorSaveBarDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private AdminEditorActionDefinition $primaryAction,
        private ?AdminEditorActionDefinition $secondaryAction = null,
        private ?string $title = null,
        private ?string $description = null,
        private ?string $titleKey = null,
        private ?string $descriptionKey = null,
    ) {}

    /**
     * Handles the primary action value in the editor configuration
     */
    public function primaryAction(): AdminEditorActionDefinition
    {
        return $this->primaryAction;
    }

    /**
     * Handles the secondaryAction value in the editor configuration
     */
    public function secondaryAction(): ?AdminEditorActionDefinition
    {
        return $this->secondaryAction;
    }

    /**
     * Processes the value of the title in the editor configuration
     */
    public function title(): ?string
    {
        return $this->title;
    }

    /**
     * Processes the value of the description in the editor configuration
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Handles the value of the titleKey in the editor configuration
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }

    /**
     * Handles the descriptionKey value in the editor configuration
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }
}
