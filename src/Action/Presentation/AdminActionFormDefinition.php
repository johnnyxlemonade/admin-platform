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

namespace Lemonade\Admin\Action\Presentation;

use InvalidArgumentException;

/**
 * Describes the transport form for the Admin action
 */
final readonly class AdminActionFormDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private string $id,
        private string $action,
        private string $method = 'POST',
        private ?string $actionUrl = null,
        private ?string $actionKey = null,
        private bool $csrf = true,
        private bool $novalidate = false,
        private bool $navigateToEditAfterCreate = false,
    ) {
        foreach (['Form ID' => $id, 'Form action' => $action, 'Form method' => $method] as $label => $value) {
            if (trim($value) === '') {
                throw new InvalidArgumentException($label . ' must not be empty.');
            }
        }
    }

    /**
     * Processes the value of 'id' in the editor configuration
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Processes the value of the action in the editor configuration
     */
    public function action(): string
    {
        return $this->action;
    }

    /**
     * Processes the value of the method in the editor configuration
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Processes the actionUrl value in the editor configuration
     */
    public function actionUrl(): ?string
    {
        return $this->actionUrl;
    }

    /**
     * Processes the actionKey value in the editor configuration
     */
    public function actionKey(): ?string
    {
        return $this->actionKey;
    }

    /**
     * Handles the CSRF value in the editor configuration
     */
    public function csrf(): bool
    {
        return $this->csrf;
    }

    /**
     * Processes the "novalidate" value in the editor configuration
     */
    public function novalidate(): bool
    {
        return $this->novalidate;
    }

    /**
     * Handles the value of `navigateToEditAfterCreate` in the editor configuration
     */
    public function navigateToEditAfterCreate(): bool
    {
        return $this->navigateToEditAfterCreate;
    }
}
