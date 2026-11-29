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

/**
 * Describes a widget ready for rendering on the dashboard
 */
final readonly class DashboardResolvedWidget
{
    /**
     * Creates a widget with assigned, sort order, and size
     */
    public function __construct(
        private DashboardWidgetRegistration $registration,
        private int $position,
        private DashboardWidgetSize $size,
    ) {}

    /**
     * Returns the registration of widgets
     */
    public function registration(): DashboardWidgetRegistration
    {
        return $this->registration;
    }

    /**
     * Returns the position of widgets in the layout
     */
    public function position(): int
    {
        return $this->position;
    }

    /**
     * Returns the size of the widgets in the layout
     */
    public function size(): DashboardWidgetSize
    {
        return $this->size;
    }
}
