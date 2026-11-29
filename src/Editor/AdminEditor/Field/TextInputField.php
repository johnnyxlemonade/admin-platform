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
 * Defines a family of native HTML text input elements
 */
final readonly class TextInputField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets the exact, type-defined configuration for the native input
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private NativeInputType $inputType,
        private ?string $placeholder,
        private ?string $placeholderKey,
        private ?string $autocomplete,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a native input field using the factory facade
     */
    public static function create(
        string $name,
        NativeInputType $inputType,
        string $label = '',
        ?string $labelKey = null,
    ): self {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), new AdminEditorInputState(), $inputType, null, null, null);
    }

    /**
     * Returns the native HTML input type
     */
    public function inputType(): NativeInputType
    {
        return $this->inputType;
    }

    /**
     * Returns the fallback placeholder text
     */
    public function placeholderText(): ?string
    {
        return $this->placeholder;
    }

    /**
     * Returns the placeholder translation key
     */
    public function placeholderKey(): ?string
    {
        return $this->placeholderKey;
    }

    /**
     * Returns the autocomplete value
     */
    public function autocompleteValue(): ?string
    {
        return $this->autocomplete;
    }

    /**
     * Sets the placeholder and its optional translation key
     */
    public function placeholder(string $placeholder, ?string $key = null): self
    {
        return new self($this->common(), $this->input(), $this->inputType, $placeholder, $key, $this->autocomplete);
    }

    /**
     * Sets the explicit autocomplete value
     */
    public function autocomplete(?string $autocomplete): self
    {
        if ($autocomplete !== null && trim($autocomplete) === '') {
            throw new InvalidArgumentException('Autocomplete value must not be empty.');
        }

        return new self($this->common(), $this->input(), $this->inputType, $this->placeholder, $this->placeholderKey, $autocomplete);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->inputType, $this->placeholder, $this->placeholderKey, $this->autocomplete);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->inputType, $this->placeholder, $this->placeholderKey, $this->autocomplete);
    }
}
