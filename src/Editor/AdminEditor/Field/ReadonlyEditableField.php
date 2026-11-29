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
 * Defines a text input for an explicit user action to unlock
 */
final readonly class ReadonlyEditableField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets a specific configuration for the unlockable input
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private ?string $placeholder,
        private ?string $placeholderKey,
        private ?string $autocomplete,
        private ?string $unlockLabel,
        private ?string $unlockLabelKey,
        private ?HiddenField $marker,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a readonly editable field from a factory facade
     */
    public static function create(string $name, string $label = '', ?string $labelKey = null): self
    {
        return new self(
            AdminEditorFieldCommon::create($name, $label, $labelKey),
            new AdminEditorInputState(readonly: true),
            null,
            null,
            null,
            null,
            null,
            null,
        );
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
     * Returns the backup text for the unlock action
     */
    public function unlockText(): ?string
    {
        return $this->unlockLabel;
    }

    /**
     * Returns the translation key for the unlock action
     */
    public function unlockKey(): ?string
    {
        return $this->unlockLabelKey;
    }

    /**
     * Returns the hidden change marker
     */
    public function markerField(): ?HiddenField
    {
        return $this->marker;
    }

    /**
     * Sets the placeholder and its optional translation key
     */
    public function placeholder(string $placeholder, ?string $key = null): self
    {
        return new self($this->common(), $this->input(), $placeholder, $key, $this->autocomplete, $this->unlockLabel, $this->unlockLabelKey, $this->marker);
    }

    /**
     * Sets the explicit autocomplete value
     */
    public function autocomplete(?string $autocomplete): self
    {
        if ($autocomplete !== null && trim($autocomplete) === '') {
            throw new InvalidArgumentException('Autocomplete value must not be empty.');
        }

        return new self($this->common(), $this->input(), $this->placeholder, $this->placeholderKey, $autocomplete, $this->unlockLabel, $this->unlockLabelKey, $this->marker);
    }

    /**
     * Sets the text for the unlock action and its translation key
     */
    public function unlock(string $label, ?string $labelKey = null): self
    {
        return new self($this->common(), $this->input(), $this->placeholder, $this->placeholderKey, $this->autocomplete, $label, $labelKey, $this->marker);
    }

    /**
     * Sets the hidden activation marker for editing
     */
    public function marker(?HiddenField $marker): self
    {
        return new self($this->common(), $this->input(), $this->placeholder, $this->placeholderKey, $this->autocomplete, $this->unlockLabel, $this->unlockLabelKey, $marker);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->placeholder, $this->placeholderKey, $this->autocomplete, $this->unlockLabel, $this->unlockLabelKey, $this->marker);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->placeholder, $this->placeholderKey, $this->autocomplete, $this->unlockLabel, $this->unlockLabelKey, $this->marker);
    }
}
