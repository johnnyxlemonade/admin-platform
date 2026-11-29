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
 * Defines a plain or rich-text textarea, including upload capabilities
 */
final readonly class TextareaField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets the precisely typed configuration for a textarea
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private ?string $placeholder,
        private ?string $placeholderKey,
        private bool $richText,
        private bool $imageUpload,
        private bool $fileUpload,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a textarea using a factory facade
     */
    public static function create(string $name, string $label = '', ?string $labelKey = null): self
    {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), new AdminEditorInputState(), null, null, false, false, false);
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
     * Determine whether the textarea uses a rich-text editor
     */
    public function isRichText(): bool
    {
        return $this->richText;
    }

    /**
     * Determine whether rich text editing supports image uploads
     */
    public function hasImageUpload(): bool
    {
        return $this->imageUpload;
    }

    /**
     * Determine whether rich text editing allows file uploads
     */
    public function hasFileUpload(): bool
    {
        return $this->fileUpload;
    }

    /**
     * Sets the placeholder and its optional translation key
     */
    public function placeholder(string $placeholder, ?string $key = null): self
    {
        return new self($this->common(), $this->input(), $placeholder, $key, $this->richText, $this->imageUpload, $this->fileUpload);
    }

    /**
     * Configures rich text editing and upload capabilities in a single step
     */
    public function richText(bool $enabled = true, bool $imageUpload = false, bool $fileUpload = false): self
    {
        return new self(
            $this->common(),
            $this->input(),
            $this->placeholder,
            $this->placeholderKey,
            $enabled,
            $enabled && $imageUpload,
            $enabled && $fileUpload,
        );
    }

    /**
     * Enables image upload for an active rich-text editor
     */
    public function imageUpload(bool $enabled = true): self
    {
        if (!$this->richText) {
            throw new InvalidArgumentException('Only rich text textarea fields may enable image upload.');
        }

        return new self($this->common(), $this->input(), $this->placeholder, $this->placeholderKey, true, $enabled, $this->fileUpload);
    }

    /**
     * Sets the file upload for the currently active rich-text editor
     */
    public function fileUpload(bool $enabled = true): self
    {
        if (!$this->richText) {
            throw new InvalidArgumentException('Only rich text textarea fields may enable file upload.');
        }

        return new self($this->common(), $this->input(), $this->placeholder, $this->placeholderKey, true, $this->imageUpload, $enabled);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->placeholder, $this->placeholderKey, $this->richText, $this->imageUpload, $this->fileUpload);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->placeholder, $this->placeholderKey, $this->richText, $this->imageUpload, $this->fileUpload);
    }
}
