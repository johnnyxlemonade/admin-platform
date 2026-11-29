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

use Lemonade\Admin\Action\Presentation\ConfirmationDefinition;

/**
 * Sets the parameters for the module's admin action
 */
final readonly class ModuleActionDefinition
{
    /**
     * Creates an action with permissions, a label, and an optional confirmation
     */
    public function __construct(
        private string $key,
        private string $permission,
        private string $labelKey,
        private ?ConfirmationDefinition $confirmation = null,
        private bool $refreshGrid = false,
    ) {}

    /**
     * Returns a unique action key
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the permissions required to execute the action
     */
    public function permission(): string
    {
        return $this->permission;
    }

    /**
     * Returns the translation key for the action label
     */
    public function labelKey(): string
    {
        return $this->labelKey;
    }

    /**
     * Returns an optional confirmation before executing the action
     */
    public function confirmation(): ?ConfirmationDefinition
    {
        return $this->confirmation;
    }

    /**
     * Determines whether the table should be refreshed after the action
     */
    public function refreshGrid(): bool
    {
        return $this->refreshGrid;
    }
}
