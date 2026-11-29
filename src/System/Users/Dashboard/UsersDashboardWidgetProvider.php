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

namespace Lemonade\Admin\System\Users\Dashboard;

use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;
use Lemonade\Admin\Dashboard\DashboardWidgetAccess;
use Lemonade\Admin\Dashboard\DashboardWidgetContent;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Dashboard\DashboardWidgetDefinition;
use Lemonade\Admin\Dashboard\DashboardWidgetLayout;
use Lemonade\Admin\Dashboard\DashboardWidgetPresentation;
use Lemonade\Admin\Dashboard\DashboardWidgetSize;
use Lemonade\Admin\Dashboard\DashboardWidgetSkeleton;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\System\Users\Models\UserModel;

/**
 * Provides a dashboard widget displaying the number of active users
 */
final readonly class UsersDashboardWidgetProvider implements DashboardWidgetProviderInterface
{
    /**
     * Sets the persistence source for the active user count
     */
    public function __construct(private readonly UserModel $users) {}

    /**
     * Declares the availability and appearance of active user widgets
     *
     * @return iterable<DashboardWidgetDefinition>
     */
    public function definitions(): iterable
    {
        yield new DashboardWidgetDefinition(
            code: 'system.users.active',
            moduleCode: 'system.users',
            presentation: new DashboardWidgetPresentation(
                translationGroup: 'users',
                titleKey: 'users.widgets.active.title',
                descriptionKey: 'users.widgets.active.description',
                icon: AdminIcon::People,
                contentView: 'users::widgets.active',
                skeleton: DashboardWidgetSkeleton::Stat,
            ),
            layout: new DashboardWidgetLayout(
                defaultOrder: 100,
                defaultSize: DashboardWidgetSize::Small,
                supportedSizes: [DashboardWidgetSize::Small, DashboardWidgetSize::Medium],
            ),
            access: DashboardWidgetAccess::permission('system.users.view'),
        );
    }

    /**
     * Loads the current number of active users for the dashboard response
     */
    public function load(
        DashboardWidgetContext $context,
        DashboardWidgetDefinition $definition,
    ): DashboardWidgetContent {
        return DashboardWidgetContent::ready([
            'activeUserCount' => $this->users->activeDashboardCount(),
        ]);
    }
}
