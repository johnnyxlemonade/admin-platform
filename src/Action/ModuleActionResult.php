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

namespace Lemonade\Admin\Action;

/**
 * Describes the result of an administrator action for an administrator client
 */
final readonly class ModuleActionResult
{
    /**
     * Creates a result object containing data, feedback, and any potential errors
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     * @param array<string, mixed> $input
     */
    private function __construct(
        private bool $successful,
        private ?string $messageKey,
        private array $data,
        private ?bool $refreshGrid,
        private bool $refreshPage,
        private string $feedbackType,
        private array $errors,
        private array $input,
    ) {}

    /**
     * Creates a successful result for the admin client
     *
     * @param array<string, mixed> $data
     */
    public static function success(?string $messageKey = null, array $data = [], ?bool $refreshGrid = null, bool $refreshPage = false): self
    {
        return new self(true, $messageKey, $data, $refreshGrid, $refreshPage, 'success', [], []);
    }

    /**
     * Creates a successful result with feedback information
     *
     * @param array<string, mixed> $data
     */
    public static function info(string $messageKey, array $data = [], ?bool $refreshGrid = null): self
    {
        return new self(true, $messageKey, $data, $refreshGrid, false, 'info', [], []);
    }

    /**
     * Creates a failed result with validation errors
     *
     * @param array<string, string> $errors
     * @param array<string, mixed> $input
     */
    public static function invalid(array $errors, array $input = []): self
    {
        return new self(false, null, [], false, false, 'error', $errors, $input);
    }

    /**
     * Determines whether the action has successfully completed
     */
    public function successful(): bool
    {
        return $this->successful;
    }

    /**
     * Returns the translation key for the feedback if one exists
     */
    public function messageKey(): ?string
    {
        return $this->messageKey;
    }

    /**
     * Returns the action result data
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * Determines whether the table should be refreshed after the action
     */
    public function refreshGrid(): bool
    {
        return $this->refreshGrid ?? false;
    }

    /**
     * Determines whether the page should be refreshed after the action
     */
    public function refreshPage(): bool
    {
        return $this->refreshPage;
    }

    /**
     * Returns the feedback type for the admin client
     */
    public function feedbackType(): string
    {
        return $this->feedbackType;
    }

    /**
     * Returns validation errors based on fields
     *
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Returns the input data returned after validation failure
     *
     * @return array<string, mixed>
     */
    public function input(): array
    {
        return $this->input;
    }

    /**
     * Adds a missing table refresh based on the action definition
     */
    public function withDefinitionDefaults(ModuleActionDefinition $definition): self
    {
        return new self(
            $this->successful,
            $this->messageKey,
            $this->data,
            $this->refreshGrid ?? $definition->refreshGrid(),
            $this->refreshPage,
            $this->feedbackType,
            $this->errors,
            $this->input,
        );
    }
}
