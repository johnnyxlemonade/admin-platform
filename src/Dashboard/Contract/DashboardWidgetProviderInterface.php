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
 * Umoznuje modulu definovat widgety a nacitat jejich obsah
 */
interface DashboardWidgetProviderInterface
{
    /**
     * Vrati definice widgetu poskytovanych modulem
     *
     * @return iterable<DashboardWidgetDefinition>
     */
    public function definitions(): iterable;

    /**
     * Nacte obsah konkretniho dostupneho widgetu
     */
    public function load(
        DashboardWidgetContext $context,
        DashboardWidgetDefinition $definition,
    ): DashboardWidgetContent;
}
