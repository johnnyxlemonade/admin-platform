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
 * Sets the default layout for dashboard widgets
 */
final readonly class DashboardWidgetLayout
{
    /**
     * Creates a layout with default and supported sizes
     *
     * @param list<DashboardWidgetSize> $supportedSizes
     */
    public function __construct(
        private int $defaultOrder,
        private DashboardWidgetSize $defaultSize,
        private array $supportedSizes,
    ) {
        if (!array_is_list($this->supportedSizes)) {
            throw new InvalidArgumentException('Dashboard widget supported sizes must be a list.');
        }

        if (!in_array($this->defaultSize, $this->supportedSizes, true)) {
            throw new InvalidArgumentException('Dashboard widget default size must be supported.');
        }

        $sizeValues = array_map(static fn(DashboardWidgetSize $size): string => $size->value, $this->supportedSizes);
        if (count(array_unique($sizeValues)) !== count($this->supportedSizes)) {
            throw new InvalidArgumentException('Dashboard widget supported sizes must be unique.');
        }
    }

    /**
     * Returns the default widget order
     */
    public function defaultOrder(): int
    {
        return $this->defaultOrder;
    }

    /**
     * Returns the default size for widgets
     */
    public function defaultSize(): DashboardWidgetSize
    {
        return $this->defaultSize;
    }

    /**
     * Returns the supported widget sizes
     *
     * @return list<DashboardWidgetSize>
     */
    public function supportedSizes(): array
    {
        return $this->supportedSizes;
    }
}
