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

namespace Lemonade\Admin\Module;

use Lemonade\Admin\Authorization\PermissionSection;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Describes the navigation and routing data for the administrative module
 */
final readonly class AdminModuleMetadata
{
    /**
     * Configures the dependencies required for working with administrative modules
     */
    public function __construct(
        private string $nameKey,
        private AdminIcon $icon,
        private AdminNavigationGroup $navigationGroup,
        private int $navigationOrder,
        private string $routeSegment,
        private ?string $navigationPermission = null,
        private bool $superAdminOnly = false,
        private ?string $descriptionKey = null,
        private ?string $name = null,
        private bool $navigationVisible = true,
        private ?PermissionSection $permissionSection = null,
        private ?string $description = null,
    ) {}

    /**
     * Returns the nameKey value from the module's metadata
     */
    public function nameKey(): string
    {
        return $this->nameKey;
    }

    /**
     * Returns the localization key for the module's short description
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }

    /**
     * Returns the icon value from the module metadata
     */
    public function icon(): AdminIcon
    {
        return $this->icon;
    }

    /**
     * Returns the navigationOrder value from the module's metadata
     */
    public function navigationOrder(): int
    {
        return $this->navigationOrder;
    }

    /**
     * Returns the value of the route segment from the module's metadata
     */
    public function routeSegment(): string
    {
        return $this->routeSegment;
    }

    /**
     * Returns the navigationPermission value from the module's metadata
     */
    public function navigationPermission(): ?string
    {
        return $this->navigationPermission;
    }

    /**
     * Returns the value of superadminonly from the module's metadata
     */
    public function superAdminOnly(): bool
    {
        return $this->superAdminOnly;
    }

    /**
     * Returns the navigation group for the module
     */
    public function navigationGroup(): AdminNavigationGroup
    {
        return $this->navigationGroup;
    }

    /**
     * Returns the module's own name without translation
     */
    public function name(): ?string
    {
        return $this->name;
    }

    /**
     * Determines whether the module is visible in the navigation
     */
    public function navigationVisible(): bool
    {
        return $this->navigationVisible;
    }

    /**
     * Returns the section for displaying module permissions
     */
    public function permissionSection(): ?PermissionSection
    {
        return $this->permissionSection;
    }

    /**
     * Returns the module's own description without translation
     */
    public function description(): ?string
    {
        return $this->description;
    }
}
