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
 * Provides the state and data for dashboard widget content
 */
final readonly class DashboardWidgetContent
{
    /**
     * Creates content with data, status, and an optional action, displayed in the footer
     *
     * @param array<string, mixed> $viewData
     */
    private function __construct(
        private DashboardWidgetContentState $state,
        private array $viewData,
        private DashboardWidgetFooterAction|null $footerAction,
    ) {}

    /**
     * Creates the ready content for widgets
     *
     * @param array<string, mixed> $viewData
     */
    public static function ready(array $viewData, DashboardWidgetFooterAction|null $footerAction = null): self
    {
        return new self(DashboardWidgetContentState::Ready, $viewData, $footerAction);
    }

    /**
     * Creates empty widget content
     */
    public static function empty(DashboardWidgetFooterAction|null $footerAction = null): self
    {
        return new self(DashboardWidgetContentState::Empty, [], $footerAction);
    }

    /**
     * Returns the state of the dashboard widgets
     */
    public function state(): DashboardWidgetContentState
    {
        return $this->state;
    }

    /**
     * Returns the data passed to the widget template
     *
     * @return array<string, mixed>
     */
    public function viewData(): array
    {
        return $this->viewData;
    }

    /**
     * Returns an optional action for the widget footer
     */
    public function footerAction(): DashboardWidgetFooterAction|null
    {
        return $this->footerAction;
    }
}
