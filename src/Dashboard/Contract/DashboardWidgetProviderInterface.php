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

namespace Lemonade\Admin\Dashboard\Contract;

use Lemonade\Admin\Dashboard\DashboardWidgetContent;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Dashboard\DashboardWidgetDefinition;

/**
 * Enables a module to define widgets and load their content
 */
interface DashboardWidgetProviderInterface
{
    /**
     * Returns the definitions of widgets provided by the module
     *
     * @return iterable<DashboardWidgetDefinition>
     */
    public function definitions(): iterable;

    /**
     * Loads the content of specific available widgets
     */
    public function load(
        DashboardWidgetContext $context,
        DashboardWidgetDefinition $definition,
    ): DashboardWidgetContent;
}
