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

namespace Lemonade\Admin\Dashboard;

use InvalidArgumentException;

/**
 * Configures the identity, display, layout, and access permissions for widgets
 */
final readonly class DashboardWidgetDefinition
{
    /**
     * Creates a widget with an ID, display, and access permissions
     */
    public function __construct(
        private string $code,
        private string $moduleCode,
        private DashboardWidgetPresentation $presentation,
        private DashboardWidgetLayout $layout,
        private DashboardWidgetAccess $access,
    ) {
        if ($this->code === '' || $this->moduleCode === '') {
            throw new InvalidArgumentException('Dashboard widget identity fields must not be empty.');
        }

        if (!str_starts_with($this->code, $this->moduleCode . '.')) {
            throw new InvalidArgumentException('Dashboard widget code must start with its module code.');
        }

    }

    /**
     * Returns a unique code for each widget
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the code of the module that owns the widget
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the widget display
     */
    public function presentation(): DashboardWidgetPresentation
    {
        return $this->presentation;
    }

    /**
     * Returns the default widget layout
     */
    public function layout(): DashboardWidgetLayout
    {
        return $this->layout;
    }

    /**
     * Returns the widget access model
     */
    public function access(): DashboardWidgetAccess
    {
        return $this->access;
    }
}
