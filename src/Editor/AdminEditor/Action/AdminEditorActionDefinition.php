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

use InvalidArgumentException;

/**
 * Describes the immutable configuration of an admin editor action
 */
final readonly class AdminEditorActionDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     * @param array<string, scalar|bool|null> $attributes
     */
    public function __construct(
        private string $label,
        private ?string $labelKey = null,
        private ?string $href = null,
        private bool $submit = false,
        private bool $primary = false,
        private array $attributes = [],
    ) {
        if (trim($label) === '' && ($labelKey === null || trim($labelKey) === '')) {
            throw new InvalidArgumentException('Action label or label key must not be empty.');
        }
    }

    /**
     * Processes the value of the label in the editor configuration
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Handles the value of the labelKey in the editor configuration
     */
    public function labelKey(): ?string
    {
        return $this->labelKey;
    }

    /**
     * Processes the href value in the editor configuration
     */
    public function href(): ?string
    {
        return $this->href;
    }

    /**
     * Handles the 'submit' value in the editor configuration
     */
    public function submit(): bool
    {
        return $this->submit;
    }

    /**
     * Processes the `primary` value in the editor configuration
     */
    public function primary(): bool
    {
        return $this->primary;
    }

    /**
     * Creates HTML attributes based on the configured settings
     * @return array<string, scalar|bool|null>
     */
    public function attributes(): array
    {
        return $this->attributes;
    }
}
