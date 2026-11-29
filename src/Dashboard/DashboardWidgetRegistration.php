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

use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;

/**
 * Connects the definition of widgets with its content provider
 */
final readonly class DashboardWidgetRegistration
{
    /**
     * Creates a widget registration with a content provider
     */
    public function __construct(
        private DashboardWidgetDefinition $definition,
        private DashboardWidgetProviderInterface $provider,
    ) {}

    /**
     * Returns the definition of registered widgets
     */
    public function definition(): DashboardWidgetDefinition
    {
        return $this->definition;
    }

    /**
     * Returns the registered widget provider
     */
    public function provider(): DashboardWidgetProviderInterface
    {
        return $this->provider;
    }
}
