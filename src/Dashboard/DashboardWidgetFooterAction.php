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
 * Sets the action displayed in the widget footer
 */
final readonly class DashboardWidgetFooterAction
{
    /**
     * Creates an action with a translation key and target route
     *
     * @param array<string, bool|float|int|string|null> $routeParameters
     */
    public function __construct(
        private string $labelKey,
        private string $routeName,
        private array $routeParameters = [],
    ) {}

    /**
     * Returns the translation key for the action label
     */
    public function labelKey(): string
    {
        return $this->labelKey;
    }

    /**
     * Returns the name of the target route
     */
    public function routeName(): string
    {
        return $this->routeName;
    }

    /**
     * Returns the target route parameters
     *
     * @return array<string, bool|float|int|string|null>
     */
    public function routeParameters(): array
    {
        return $this->routeParameters;
    }
}
