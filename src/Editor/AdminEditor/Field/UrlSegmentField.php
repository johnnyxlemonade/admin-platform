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
 * Defines the canonical URL segment and its associated action transport
 */
final readonly class UrlSegmentField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets URL metadata and action transport
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private ?string $prefix,
        private ?string $sourceField,
        private bool $autoGenerate,
        private ?string $actionKey,
        private ?string $actionLabel,
        private ?string $actionLabelKey,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates a URL segment from a factory facade
     */
    public static function create(string $name, string $label = '', ?string $labelKey = 'admin.url_segment.label'): self
    {
        return new self(AdminEditorFieldCommon::create($name, $label, $labelKey), new AdminEditorInputState(), null, null, false, null, null, null);
    }

    /**
     * Returns the canonical path prefix that needs to be added
     */
    public function pathPrefix(): ?string
    {
        return $this->prefix;
    }

    /**
     * Returns the source field of the automatic segment
     */
    public function sourceField(): ?string
    {
        return $this->sourceField;
    }

    /**
     * Determine whether a null URL segment follows the source field
     */
    public function autoGenerates(): bool
    {
        return $this->autoGenerate;
    }

    /**
     * Returns the key for the individual URL action
     */
    public function actionKey(): ?string
    {
        return $this->actionKey;
    }

    /**
     * Returns the backup URL text for the action
     */
    public function actionText(): ?string
    {
        return $this->actionLabel;
    }

    /**
     * Returns the translation key for the URL action
     */
    public function actionTranslationKey(): ?string
    {
        return $this->actionLabelKey;
    }

    /**
     * Sets the required prefix for the canonical path
     */
    public function prefix(?string $prefix): self
    {
        return new self($this->common(), $this->input(), $prefix, $this->sourceField, $this->autoGenerate, $this->actionKey, $this->actionLabel, $this->actionLabelKey);
    }

    /**
     * Sets the source field and automatic generation
     */
    public function source(string $field, bool $autoGenerate = false): self
    {
        if (trim($field) === '') {
            throw new InvalidArgumentException('URL segment source field must not be empty.');
        }

        return new self($this->common(), $this->input(), $this->prefix, $field, $autoGenerate, $this->actionKey, $this->actionLabel, $this->actionLabelKey);
    }

    /**
     * Sets a separate module action for changing the URL
     */
    public function action(
        string $key,
        string $label = '',
        ?string $labelKey = 'admin.url_segment.save',
    ): self {
        if (trim($key) === '') {
            throw new InvalidArgumentException('URL change action key must not be empty.');
        }
        if (trim($label) === '' && ($labelKey === null || trim($labelKey) === '')) {
            throw new InvalidArgumentException('URL change action label or label key must not be empty.');
        }

        return new self($this->common(), $this->input(), $this->prefix, $this->sourceField, $this->autoGenerate, $key, $label, $labelKey);
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self($common, $this->input(), $this->prefix, $this->sourceField, $this->autoGenerate, $this->actionKey, $this->actionLabel, $this->actionLabelKey);
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self($this->common(), $input, $this->prefix, $this->sourceField, $this->autoGenerate, $this->actionKey, $this->actionLabel, $this->actionLabelKey);
    }
}
