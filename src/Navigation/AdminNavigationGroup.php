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
 * Represents a group of ordered navigation items
 */
final readonly class AdminNavigationGroup implements AdminNavigationEntryInterface
{
    /**
     * Sets the values required for displaying the navigation
     * @param list<AdminNavigationItem> $items
     */
    public function __construct(
        private string $key,
        private int $order,
        private string $code,
        private string $label,
        private string $labelKey,
        private AdminIcon $icon,
        private array $items,
    ) {}

    /**
     * Returns a stable navigation entry key
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the order of the navigation item or group
     */
    public function order(): int
    {
        return $this->order;
    }

    /**
     * Returns the navigation group code
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the displayed navigation label
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the translation key for the navigation label
     */
    public function labelKey(): string
    {
        return $this->labelKey;
    }

    /**
     * Returns the icon used in the navigation
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }

    /**
     * Returns the sorted and authorized navigation items
     * @return list<AdminNavigationItem>
     */
    public function items(): array
    {
        return $this->items;
    }
}
