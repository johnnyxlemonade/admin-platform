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
 * Defines a single select with a separate module action
 */
final readonly class ActionSelectField extends AdminEditorInputFieldDefinition
{
    /**
     * Sets options and a separate action transport
     *
     * @param array<int|string, string> $options
     */
    private function __construct(
        AdminEditorFieldCommon $common,
        AdminEditorInputState $input,
        private array $options,
        private string $actionKey,
        private string $actionLabel,
        private ?string $actionLabelKey,
    ) {
        parent::__construct($common, $input);
    }

    /**
     * Creates an action select using a factory facade
     */
    public static function create(
        string $name,
        string $actionKey,
        string $label = '',
        ?string $labelKey = null,
        string $actionLabel = '',
        ?string $actionLabelKey = null,
    ): self {
        if (trim($actionKey) === '') {
            throw new InvalidArgumentException('Action select key must not be empty.');
        }
        if (trim($actionLabel) === '' && ($actionLabelKey === null || trim($actionLabelKey) === '')) {
            throw new InvalidArgumentException('Action select label or label key must not be empty.');
        }

        return new self(
            AdminEditorFieldCommon::create($name, $label, $labelKey),
            new AdminEditorInputState(),
            [],
            $actionKey,
            $actionLabel,
            $actionLabelKey,
        );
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
     * Returns the key for the specific action
     */
    public function actionKey(): string
    {
        return $this->actionKey;
    }

    /**
     * Returns the backup text for the action
     */
    public function actionText(): string
    {
        return $this->actionLabel;
    }

    /**
     * Returns the action translation key
     */
    public function actionTranslationKey(): ?string
    {
        return $this->actionLabelKey;
    }

    /**
     * Sets the select options
     *
     * @param array<int|string, string> $options
     */
    public function options(array $options): self
    {
        return new self(
            $this->common(),
            $this->input(),
            $options,
            $this->actionKey,
            $this->actionLabel,
            $this->actionLabelKey,
        );
    }

    /**
     * Creates a field with new common data
     */
    protected function withCommon(AdminEditorFieldCommon $common): static
    {
        return new self(
            $common,
            $this->input(),
            $this->options,
            $this->actionKey,
            $this->actionLabel,
            $this->actionLabelKey,
        );
    }

    /**
     * Creates a field with a new input state
     */
    protected function withInputState(AdminEditorInputState $input): static
    {
        return new self(
            $this->common(),
            $input,
            $this->options,
            $this->actionKey,
            $this->actionLabel,
            $this->actionLabelKey,
        );
    }
}
