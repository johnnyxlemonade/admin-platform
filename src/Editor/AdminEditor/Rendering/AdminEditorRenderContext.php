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

namespace Lemonade\Admin\Editor\AdminEditor\Rendering;

/**
 * Processes the data required for the administrative editor
 */
final readonly class AdminEditorRenderContext
{
    /**
     * Sets dependencies and validates input values for the object
     * @param array<string, mixed> $values
     * @param array<string, mixed> $oldInput
     * @param array<string, string|list<string>> $errors
     */
    public function __construct(
        private array $values = [],
        private array $oldInput = [],
        private array $errors = [],
        private string $mode = 'edit',
        private ?string $moduleCode = null,
        private ?int $entityId = null,
    ) {
        if (($this->moduleCode === null) !== ($this->entityId === null)) {
            throw new \InvalidArgumentException('Module code and entity ID must be provided together.');
        }
        if ($this->moduleCode !== null && trim($this->moduleCode) === '') {
            throw new \InvalidArgumentException('Module code must not be empty.');
        }
        if ($this->entityId !== null && $this->entityId <= 0) {
            throw new \InvalidArgumentException('Entity ID must be positive.');
        }
    }

    /**
     * Processes the `values` within the editor configuration
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * Handles the oldInput value in the editor configuration
     * @return array<string, mixed>
     */
    public function oldInput(): array
    {
        return $this->oldInput;
    }

    /**
     * Handles the `errors` value in the editor configuration
     * @return array<string, string|list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Handles the value of the 'mode' setting in the editor configuration
     */
    public function mode(): string
    {
        return $this->mode;
    }

    /**
     * Returns the module that owns the rendered entity context
     */
    public function moduleCode(): ?string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the ID of the rendered entity for the module capability
     */
    public function entityId(): ?int
    {
        return $this->entityId;
    }

    /**
     * Processes the value of errorsfor in the editor configuration
     * @return list<string>
     */
    public function errorsFor(string $field): array
    {
        $errors = $this->errors[$field] ?? [];
        return is_array($errors) ? array_values($errors) : [$errors];
    }
}
