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

namespace Lemonade\Admin\Editor\AdminEditor\Field;

use InvalidArgumentException;

/**
 * Holds a small, shared configuration for the editor field's identity and text
 */
final readonly class AdminEditorFieldCommon
{
    /**
     * Sets all common field values
     */
    private function __construct(
        private string $name,
        private string $label,
        private ?string $labelKey,
        private ?string $help,
        private ?string $helpKey,
        private mixed $defaultValue,
        private bool $hasDefaultValue,
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Field name must not be empty.');
        }
    }

    /**
     * Creates a common configuration for new fields
     */
    public static function create(string $name, string $label = '', ?string $labelKey = null): self
    {
        return new self($name, $label, $labelKey, null, null, null, false);
    }

    /**
     * Returns the field's transport name
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the backup label text
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the translation key for the label
     */
    public function labelKey(): ?string
    {
        return $this->labelKey;
    }

    /**
     * Returns the help text
     */
    public function help(): ?string
    {
        return $this->help;
    }

    /**
     * Returns the help key translation
     */
    public function helpKey(): ?string
    {
        return $this->helpKey;
    }

    /**
     * Returns the default value for the field
     */
    public function defaultValue(): mixed
    {
        return $this->defaultValue;
    }

    /**
     * Determine whether a default value was explicitly set for the field
     */
    public function hasDefaultValue(): bool
    {
        return $this->hasDefaultValue;
    }

    /**
     * Creates a configuration with new label text
     */
    public function withLabel(string $label): self
    {
        return new self($this->name, $label, $this->labelKey, $this->help, $this->helpKey, $this->defaultValue, $this->hasDefaultValue);
    }

    /**
     * Creates a configuration with a new translation key for the label
     */
    public function withLabelKey(?string $labelKey): self
    {
        return new self($this->name, $this->label, $labelKey, $this->help, $this->helpKey, $this->defaultValue, $this->hasDefaultValue);
    }

    /**
     * Creates a configuration with a new help text
     */
    public function withHelp(string $help, ?string $helpKey): self
    {
        return new self($this->name, $this->label, $this->labelKey, $help, $helpKey, $this->defaultValue, $this->hasDefaultValue);
    }

    /**
     * Creates a configuration with a new translation key for the help text
     */
    public function withHelpKey(?string $helpKey): self
    {
        return new self($this->name, $this->label, $this->labelKey, $this->help ?? '', $helpKey, $this->defaultValue, $this->hasDefaultValue);
    }

    /**
     * Creates a configuration with an explicit structural default
     */
    public function withDefaultValue(mixed $defaultValue): self
    {
        return new self($this->name, $this->label, $this->labelKey, $this->help, $this->helpKey, $defaultValue, true);
    }
}
