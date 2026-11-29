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

namespace Lemonade\Admin\System\Modules\Dashboard;

use Lemonade\Admin\Authorization\PermissionSection;
use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;
use Lemonade\Admin\Dashboard\DashboardWidgetAccess;
use Lemonade\Admin\Dashboard\DashboardWidgetContent;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Dashboard\DashboardWidgetDefinition;
use Lemonade\Admin\Dashboard\DashboardWidgetLayout;
use Lemonade\Admin\Dashboard\DashboardWidgetPresentation;
use Lemonade\Admin\Dashboard\DashboardWidgetSize;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Navigation\AdminNavigation;
use Lemonade\Admin\Navigation\AdminNavigationGroup;
use Lemonade\Admin\Navigation\AdminNavigationItem;

/**
 * Provides a dashboard widget from the already authorized Admin navigation
 */
final readonly class ModulesDashboardWidgetProvider implements DashboardWidgetProviderInterface
{
    /**
     * Configures authorized navigation and registration with shared module membership
     */
    public function __construct(
        private AdminNavigation $navigation,
        private AdminModuleRegistry $registry,
    ) {}

    /**
     * Declares a link widget to available administrative modules
     *
     * @return iterable<DashboardWidgetDefinition>
     */
    public function definitions(): iterable
    {
        yield new DashboardWidgetDefinition(
            code: 'system.modules.active',
            moduleCode: 'system.modules',
            presentation: new DashboardWidgetPresentation(
                translationGroup: 'modules',
                titleKey: 'modules.widgets.active.title',
                descriptionKey: 'modules.widgets.active.description',
                icon: AdminIcon::Boxes,
                contentView: 'modules::widgets.active',
                emptyMessageKey: 'modules.widgets.active.empty',
            ),
            layout: new DashboardWidgetLayout(
                defaultOrder: 300,
                defaultSize: DashboardWidgetSize::Medium,
                supportedSizes: [DashboardWidgetSize::Small, DashboardWidgetSize::Medium, DashboardWidgetSize::Large, DashboardWidgetSize::Full],
            ),
            access: DashboardWidgetAccess::authenticated(),
        );
    }

    /**
     * Displays only authorized module navigation items in widget content
     */
    public function load(
        DashboardWidgetContext $context,
        DashboardWidgetDefinition $definition,
    ): DashboardWidgetContent {
        unset($context, $definition);

        $sections = [];
        foreach ($this->navigation->items() as $entry) {
            $items = $entry instanceof AdminNavigationGroup ? $entry->items() : ($entry instanceof AdminNavigationItem ? [$entry] : []);
            foreach ($items as $item) {
                $moduleCode = $item->moduleCode();
                if ($moduleCode === null) {
                    continue;
                }

                $sections[$this->registry->permissionSection($moduleCode)->value][] = [
                    'label' => $item->label(),
                    'icon' => $item->icon()?->value,
                    'route' => $item->route(),
                    'routeParameters' => $item->routeParameters(),
                ];
            }
        }

        if ($sections === []) {
            return DashboardWidgetContent::empty();
        }

        $groups = [];
        foreach (PermissionSection::cases() as $section) {
            if (isset($sections[$section->value])) {
                $groups[] = ['section' => $section->value, 'modules' => $sections[$section->value]];
            }
        }

        return DashboardWidgetContent::ready(['groups' => $groups]);
    }
}
