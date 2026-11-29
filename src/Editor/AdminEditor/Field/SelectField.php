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

/**
 * Defines a single or multiple select and its static options
 */
final readonly class SelectField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets the select configuration
     *
     * @param array<int|string, string> $options
     * @param array<int|string, string> $optionLabelKeys
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private array $options,
        private array $optionLabelKeys,
        private bool $multiple,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a select element using a factory facade
     */
    public static function create(string $name, string $label = '', ?string $labelKey = null): self
    {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), new AdminEditorInputState(), [], [], false);
    }

    /**
     * Returns the list of options
     *
     * @return array<int|string, string>
     */
    public function selectOptions(): array
    {
        return $this->options;
    }

    /**
     * Returns the translation keys for select options
     *
     * @return array<int|string, string>
     */
    public function selectOptionLabelKeys(): array
    {
        return $this->optionLabelKeys;
    }

    /**
     * Determine whether the select element accepts multiple values
     */
    public function isMultiple(): bool
    {
        return $this->multiple;
    }

    /**
     * Sets the select options
     *
     * @param array<int|string, string> $options
     */
    public function options(array $options): self
    {
        return new self($this->common(), $this->input(), $options, $this->optionLabelKeys, $this->multiple);
    }

    /**
     * Sets the translation keys for select options
     *
     * @param array<int|string, string> $keys
     */
    public function optionLabelKeys(array $keys): self
    {
        return new self($this->common(), $this->input(), $this->options, $keys, $this->multiple);
    }

    /**
     * Sets the multiple selection option for the transport select
     */
    public function multiple(bool $multiple = true): self
    {
        return new self($this->common(), $this->input(), $this->options, $this->optionLabelKeys, $multiple);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->options, $this->optionLabelKeys, $this->multiple);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->options, $this->optionLabelKeys, $this->multiple);
    }
}
