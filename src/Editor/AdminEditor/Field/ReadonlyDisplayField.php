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
 * Defines a simple, non-editable text output
 */
final readonly class ReadonlyDisplayField extends AdminEditorFieldDefinition
{
    /**
     * Sets the output display configuration
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        private ?string $displayValueKey,
        private bool $code,
    ) {
        parent::__construct($common);
    }

    /**
     * Creates a read-only display field from a factory facade
     */
    public static function create(string $name, string $label = '', ?string $labelKey = null): self
    {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), null, false);
    }

    /**
     * Returns the translation key for the displayed value
     */
    public function displayTranslationKey(): ?string
    {
        return $this->displayValueKey;
    }

    /**
     * Determine whether the value is rendered as code
     */
    public function displaysAsCode(): bool
    {
        return $this->code;
    }

    /**
     * Sets the translation key for the displayed value
     */
    public function displayValueKey(?string $key): self
    {
        return new self($this->common(), $key, $this->code);
    }

    /**
     * Sets the code representation of the value
     */
    public function asCode(bool $code = true): self
    {
        return new self($this->common(), $this->displayValueKey, $code);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->displayValueKey, $this->code);
    }
}
