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
 * Defines a checkbox or visual toggle with the same transport
 */
final readonly class BooleanField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets the boolean presentation type
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private bool $toggle,
        private bool $submitUnchecked = false,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a boolean field from a factory facade
     */
    public static function create(string $name, bool $toggle, string $label = '', ?string $labelKey = null): self
    {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), new AdminEditorInputState(), $toggle);
    }

    /**
     * Determine whether the checkbox is rendered as a toggle switch
     */
    public function isToggle(): bool
    {
        return $this->toggle;
    }

    /**
     * Submits an explicit zero when the editable control is unchecked
     */
    public function submitUnchecked(): self
    {
        return new self($this->common(), $this->input(), $this->toggle, submitUnchecked: true);
    }

    public function submitsUnchecked(): bool
    {
        return $this->submitUnchecked;
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->toggle, $this->submitUnchecked);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->toggle, $this->submitUnchecked);
    }
}
