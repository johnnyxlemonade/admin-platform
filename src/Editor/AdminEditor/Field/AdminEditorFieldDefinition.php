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

use Lemonade\Admin\Editor\AdminEditor\AdminEditorBlock;

/**
 * Shares only the identity and presentation metadata for all editor fields
 */
abstract readonly class AdminEditorFieldDefinition implements AdminEditorBlock
{
    /**
     * Sets the common configuration for the field
     */
    protected function __construct(private AdminEditorFieldCommon $common) {}

    /**
     * Returns the field's transport name
     */
    final public function name(): string
    {
        return $this->common->name();
    }

    /**
     * Returns the backup label text
     */
    final public function labelText(): string
    {
        return $this->common->label();
    }

    /**
     * Returns the translation key for the label
     */
    final public function labelTranslationKey(): ?string
    {
        return $this->common->labelKey();
    }

    /**
     * Returns the help text
     */
    final public function helpText(): ?string
    {
        return $this->common->help();
    }

    /**
     * Returns the help key translation
     */
    final public function helpTranslationKey(): ?string
    {
        return $this->common->helpKey();
    }

    /**
     * Determine whether the field defines a default structure
     */
    final public function hasDefaultValue(): bool
    {
        return $this->common->hasDefaultValue();
    }

    /**
     * Returns the default value for the field
     */
    final public function structuralDefaultValue(): mixed
    {
        return $this->common->defaultValue();
    }

    /**
     * Sets the backup label for the field
     */
    final public function label(string $label): static
    {
        return $this->withCommon($this->common->withLabel($label));
    }

    /**
     * Sets the translation key for the label
     */
    final public function labelKey(?string $labelKey): static
    {
        return $this->withCommon($this->common->withLabelKey($labelKey));
    }

    /**
     * Sets the help text and its optional translation key
     */
    final public function help(string $help, ?string $key = null): static
    {
        return $this->withCommon($this->common->withHelp($help, $key));
    }

    /**
     * Sets the translation key for the help text
     */
    final public function helpKey(?string $helpKey): static
    {
        return $this->withCommon($this->common->withHelpKey($helpKey));
    }

    /**
     * Sets the default structure, including explicit null values
     */
    final public function defaultValue(mixed $value): static
    {
        return $this->withCommon($this->common->withDefaultValue($value));
    }

    /**
     * Returns the common configuration for a specific immutable reconstruction
     */
    final protected function common(): AdminEditorFieldCommon
    {
        return $this->common;
    }

    /**
     * Creates the same specific field with new common data
     */
    abstract protected function withCommon(AdminEditorFieldCommon $common): static;
}
