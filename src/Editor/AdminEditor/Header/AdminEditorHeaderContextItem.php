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
 * Describes a navigation option within the editor header context
 */
final readonly class AdminEditorHeaderContextItem
{
    /**
     * Sets the navigation, active state, and supplementary text for the selection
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
     * Returns the label for the option
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the internal navigation selection target
     */
    public function href(): string
    {
        return $this->href;
    }

    /**
     * Determines the active context item
     */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Returns an optional secondary state for the selection
     */
    public function secondary(): ?string
    {
        return $this->secondary;
    }

    /**
     * Returns the short code for the displayed language
     */
    public function code(): ?string
    {
        return $this->code;
    }

    /**
     * Determines whether the language already has a saved content variation
     */
    public function translationExists(): ?bool
    {
        return $this->translationExists;
    }
}
