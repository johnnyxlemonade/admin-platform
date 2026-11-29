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

namespace Lemonade\Admin\DataGrid;

use InvalidArgumentException;
use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Describes the primary action displayed above the data grid
 */
final readonly class DataGridPrimaryAction
{
    /**
     * Sets the text, icon, and link variant for the action (modal or standard)
     */
    public function __construct(
        private string $translationKey,
        private AdminIcon $icon,
        private ?string $href = null,
        private ?string $modalUrl = null,
        private ?string $modalSize = null,
        private ?AdminActionFormDefinition $actionForm = null,
    ) {
        if ($actionForm !== null) {
            if ($href !== null || $modalUrl !== null || $modalSize !== null) {
                throw new InvalidArgumentException('Action primary action cannot define a link or modal target.');
            }

            if ($actionForm->actionUrl() === null || $actionForm->actionKey() === null) {
                throw new InvalidArgumentException('Action primary action requires an AJAX action form.');
            }

            return;
        }

        if ($href === null || trim($href) === '') {
            throw new InvalidArgumentException('Link primary action requires a target URL.');
        }
    }

    /**
     * Creates a primary action for an existing standard editor action form
     */
    public static function action(string $translationKey, AdminIcon $icon, AdminActionFormDefinition $form): self
    {
        return new self(
            translationKey: $translationKey,
            icon: $icon,
            actionForm: $form,
        );
    }

    /**
     * Returns the translation key for the action label
     */
    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /**
     * Returns the icon for the action
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }

    /**
     * Returns the target link for the action
     */
    public function href(): ?string
    {
        return $this->href;
    }

    /**
     * Returns the URL of the modal editor if the action opens it
     */
    public function modalUrl(): ?string
    {
        return $this->modalUrl;
    }

    /**
     * Returns the size of the modal editor if one is defined
     */
    public function modalSize(): ?string
    {
        return $this->modalSize;
    }

    /**
     * Returns the standard action form if the action is not a link
     */
    public function actionForm(): ?AdminActionFormDefinition
    {
        return $this->actionForm;
    }
}
