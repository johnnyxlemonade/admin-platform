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

namespace Lemonade\Admin\Editor;

use Lemonade\Framework\Validation\ValidationResult;

/**
 * Processes the data required for the administrative editor
 */
final readonly class EditorSaveOutcome
{
    /**
     * Sets dependencies and validates input values for the object
     * @param array<string, mixed> $input
     */
    private function __construct(
        private ?EditorSaveResult $result,
        private ?ValidationResult $validation,
        private array $input,
    ) {}

    /**
     * Creates a value for saved
     */
    public static function saved(EditorSaveResult $result): self
    {
        return new self($result, null, []);
    }

    /**
     * Creates a value for invalid
     * @param array<string, mixed> $input
     */
    public static function invalid(ValidationResult $validation, array $input): self
    {
        return new self(null, $validation, $input);
    }

    /**
     * Determines the saved status
     */
    public function isSaved(): bool
    {
        return $this->result !== null;
    }

    /**
     * Processes the value in the editor configuration
     */
    public function result(): EditorSaveResult
    {
        if ($this->result === null) {
            throw new \LogicException('Editor save result is unavailable for invalid input.');
        }

        return $this->result;
    }

    /**
     * Handles the validation value in the editor configuration
     */
    public function validation(): ValidationResult
    {
        if ($this->validation === null) {
            throw new \LogicException('Validation result is unavailable after a successful save.');
        }

        return $this->validation;
    }

    /**
     * Processes the input value within the editor configuration
     * @return array<string, mixed>
     */
    public function input(): array
    {
        return $this->input;
    }
}
