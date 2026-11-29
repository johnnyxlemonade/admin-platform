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

namespace Lemonade\Admin\Navigation;

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Describes the code, name, sort order, and icon for the navigation group
 */
final readonly class AdminNavigationGroupDefinition
{
    /**
     * Sets the values required for displaying the navigation
     */
    public function __construct(
        private string $code,
        private string $nameKey,
        private int $order,
        private AdminIcon $icon,
    ) {}

    /**
     * Returns the navigation group code
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the localization key for the group name
     */
    public function nameKey(): string
    {
        return $this->nameKey;
    }

    /**
     * Returns the order of the navigation item or group
     */
    public function order(): int
    {
        return $this->order;
    }

    /**
     * Returns the icon used in the navigation
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }
}
