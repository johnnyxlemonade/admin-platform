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

namespace Lemonade\Admin\DataGrid\Action;

use InvalidArgumentException;
use Lemonade\Admin\Action\Presentation\ConfirmationDefinition;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Defines a single action for bulk processing of selected records
 */
final readonly class DataGridBulkActionDefinition
{
    /**
     * Creates the configuration for a bulk action and validates required values
     *
     * @param list<string> $allowedViews
     */
    public function __construct(
        private string $label,
        private AdminIcon $icon,
        private string $endpoint,
        private string $action,
        private array $allowedViews,
        private ?ConfirmationDefinition $confirmation = null,
        private DataGridRowActionRisk $risk = DataGridRowActionRisk::Normal,
        private bool $download = false,
    ) {
        if ($this->label === '' || $this->endpoint === '' || $this->action === '') {
            throw new InvalidArgumentException('DataGrid bulk action fields must not be empty.');
        }

        if ($this->allowedViews === [] || array_filter($this->allowedViews, static fn(mixed $view): bool => !is_string($view) || $view === '') !== []) {
            throw new InvalidArgumentException('DataGrid bulk actions must declare non-empty allowed views.');
        }
    }

    /**
     * Returns the text displayed to the user
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the icon for the action
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }

    /**
     * Returns the address to which the action should be sent
     */
    public function endpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * Returns the name of the action sent to the server
     */
    public function action(): string
    {
        return $this->action;
    }

    /**
     * Returns the views in which the action is available
     *
     * @return list<string>
     */
    public function allowedViews(): array
    {
        return $this->allowedViews;
    }

    /**
     * Returns the confirmation message displayed before the action is executed
     */
    public function confirmation(): ?ConfirmationDefinition
    {
        return $this->confirmation;
    }

    /**
     * Returns the risk level of the action
     */
    public function risk(): DataGridRowActionRisk
    {
        return $this->risk;
    }

    /**
     * Determines whether the action submits the standard form for downloading a file
     */
    public function download(): bool
    {
        return $this->download;
    }
}
