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
 * Shares only the flags and attributes of actual form input elements
 */
abstract readonly class AdminEditorInputFieldDefinition extends AdminEditorFieldDefinition
{
    /**
     * Sets the common and input configuration for the field
     */
    protected function __construct(AdminEditorFieldCommon $common, private AdminEditorInputState $input)
    {
        parent::__construct($common);
    }

    /**
     * Determine whether the input is required
     */
    final public function isRequired(): bool
    {
        return $this->input->required();
    }

    /**
     * Determine whether the input is read-only
     */
    final public function isReadonly(): bool
    {
        return $this->input->readonly();
    }

    /**
     * Determine whether the input is disabled
     */
    final public function isDisabled(): bool
    {
        return $this->input->disabled();
    }

    /**
     * Returns the input's own HTML attributes
     *
     * @return array<string, scalar|bool|null>
     */
    final public function inputAttributes(): array
    {
        return $this->input->attributes();
    }

    /**
     * Sets the required flag for the input
     */
    final public function required(bool $required = true): static
    {
        return $this->withInputState($this->input->withRequired($required));
    }

    /**
     * Sets the read-only flag for the input
     */
    final public function readonly(bool $readonly = true): static
    {
        return $this->withInputState($this->input->withReadonly($readonly));
    }

    /**
     * Sets the disabled flag for the input field
     */
    final public function disabled(bool $disabled = true): static
    {
        return $this->withInputState($this->input->withDisabled($disabled));
    }

    /**
     * Replaces the input's own HTML attributes
     *
     * @param array<string, scalar|bool|null> $attributes
     */
    final public function attributes(array $attributes): static
    {
        return $this->withInputState($this->input->withAttributes($attributes));
    }

    /**
     * Returns the input state for a specific immutable reconstruction
     */
    final protected function input(): AdminEditorInputState
    {
        return $this->input;
    }

    /**
     * Creates the same specific input field with a new input state
     */
    abstract protected function withInputState(AdminEditorInputState $input): static;
}
