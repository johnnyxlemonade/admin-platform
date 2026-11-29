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
use Lemonade\Admin\Module\AdminModuleMetadata;
use Lemonade\Admin\Module\AdminNavigationGroup;

/**
 * Represents a navigation link item
 */
final readonly class AdminNavigationItem implements AdminNavigationEntryInterface
{
    /**
     * Sets the values required for displaying the navigation
     * @param array<string, bool|float|int|string|null> $routeParameters
     */
    public function __construct(
        private string $key,
        private int $order,
        private string $label,
        private ?string $labelKey,
        private string $route,
        private array $routeParameters,
        private bool $routePrefix,
        private ?AdminIcon $icon,
        private ?string $moduleCode,
        private ?AdminNavigationGroup $moduleNavigationGroup = null,
        private ?string $moduleRouteSegment = null,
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
     * Returns the displayed navigation label
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the translation key for the navigation label
     */
    public function labelKey(): ?string
    {
        return $this->labelKey;
    }

    /**
     * Returns the named route for the target page
     */
    public function route(): string
    {
        return $this->route;
    }

    /**
     * Returns the parameters passed to the target route
     * @return array<string, bool|float|int|string|null>
     */
    public function routeParameters(): array
    {
        return $this->routeParameters;
    }

    /**
     * Determines whether the link uses the module route prefix
     */
    public function routePrefix(): bool
    {
        return $this->routePrefix;
    }

    /**
     * Returns the icon used in the navigation
     */
    public function icon(): ?AdminIcon
    {
        return $this->icon;
    }

    /**
     * Returns the code of the module that owns the item
     */
    public function moduleCode(): ?string
    {
        return $this->moduleCode;
    }

    /**
     * Determines whether the item belongs to the currently open standard module
     */
    public function isActiveFor(?AdminModuleMetadata $metadata): bool
    {
        return $metadata !== null
            && $this->moduleNavigationGroup === $metadata->navigationGroup()
            && $this->moduleRouteSegment === $metadata->routeSegment();
    }
}
