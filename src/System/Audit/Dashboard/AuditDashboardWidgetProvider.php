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

namespace Lemonade\Admin\System\Audit\Dashboard;

use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;
use Lemonade\Admin\Dashboard\DashboardWidgetAccess;
use Lemonade\Admin\Dashboard\DashboardWidgetContent;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Dashboard\DashboardWidgetDefinition;
use Lemonade\Admin\Dashboard\DashboardWidgetFooterAction;
use Lemonade\Admin\Dashboard\DashboardWidgetLayout;
use Lemonade\Admin\Dashboard\DashboardWidgetPresentation;
use Lemonade\Admin\Dashboard\DashboardWidgetSize;
use Lemonade\Admin\Dashboard\DashboardWidgetSkeleton;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\System\Audit\AuditEventPresenter;
use Lemonade\Admin\System\Audit\Models\AuditLogModel;

/**
 * Provides a dashboard widget displaying recent system audit events
 */
final readonly class AuditDashboardWidgetProvider implements DashboardWidgetProviderInterface
{
    /**
     * Sets the event source and their localized versions
     */
    public function __construct(
        private AuditLogModel $audit,
        private AuditEventPresenter $presenter,
    ) {}

    /**
     * Declares a widget displaying the latest events, accessible with audit permissions
     *
     * @return iterable<DashboardWidgetDefinition>
     */
    public function definitions(): iterable
    {
        yield new DashboardWidgetDefinition(
            code: 'system.audit.recent',
            moduleCode: 'system.audit',
            presentation: new DashboardWidgetPresentation(
                translationGroup: 'audit',
                titleKey: 'audit.widgets.recent.title',
                descriptionKey: 'audit.widgets.recent.description',
                icon: AdminIcon::ClockHistory,
                contentView: 'audit::widgets.recent',
                emptyMessageKey: 'audit.widgets.recent.empty',
                skeleton: DashboardWidgetSkeleton::List,
            ),
            layout: new DashboardWidgetLayout(
                defaultOrder: 200,
                defaultSize: DashboardWidgetSize::Medium,
                supportedSizes: [DashboardWidgetSize::Medium, DashboardWidgetSize::Large, DashboardWidgetSize::Full],
            ),
            access: DashboardWidgetAccess::permission('system.audit.view'),
        );
    }

    /**
     * Loads the latest events and prepares their data for the widget template
     */
    public function load(
        DashboardWidgetContext $context,
        DashboardWidgetDefinition $definition,
    ): DashboardWidgetContent {
        $footer = new DashboardWidgetFooterAction('audit.widgets.recent.view_all', 'admin.system.module.index', ['module' => 'audit']);
        $events = $this->audit->recentForDashboard(6);
        if ($events === []) {
            return DashboardWidgetContent::empty($footer);
        }

        $items = [];
        foreach ($events as $event) {
            $items[] = [
                'actor' => $this->presenter->actor($event),
                'action' => $this->presenter->description($event['event_code'], $event['payload']),
                'icon' => $this->presenter->icon($event['event_code'])->value,
                'module' => $this->presenter->moduleLabel($event['module_code']),
                'createdAt' => $event['created_at'],
            ];
        }

        return DashboardWidgetContent::ready(['items' => $items], $footer);
    }
}
