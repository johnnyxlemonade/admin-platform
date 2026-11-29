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
 * Defines a stateful, displayable field
 */
final readonly class StatusDisplayField extends AdminEditorFieldDefinition
{
    /**
     * Sets the status variant and presentation metadata
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        private AdminEditorStatusVariant $variant,
        private ?string $displayValueKey,
        private bool $indicator,
    ) {
        parent::__construct($common);
    }

    /**
     * Creates a status display from the factory facade
     */
    public static function create(
        string $name,
        string $label = '',
        ?string $labelKey = null,
        AdminEditorStatusVariant $variant = AdminEditorStatusVariant::Muted,
    ): self {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), $variant, null, true);
    }

    /**
     * Returns the visual variant of the status
     */
    public function variant(): AdminEditorStatusVariant
    {
        return $this->variant;
    }

    /**
     * Returns the translation key for the displayed value
     */
    public function displayTranslationKey(): ?string
    {
        return $this->displayValueKey;
    }

    /**
     * Determines whether the status displays an indicator
     */
    public function displaysIndicator(): bool
    {
        return $this->indicator;
    }

    /**
     * Sets the translation key for the displayed value
     */
    public function displayValueKey(?string $key): self
    {
        return new self($this->common(), $this->variant, $key, $this->indicator);
    }

    /**
     * Sets the visibility of status indicators
     */
    public function indicator(bool $indicator = true): self
    {
        return new self($this->common(), $this->variant, $this->displayValueKey, $indicator);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->variant, $this->displayValueKey, $this->indicator);
    }
}
