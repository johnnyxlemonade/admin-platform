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
 * Registers the service ID of dashboard providers
 */
final class DashboardWidgetRegistry
{
    /** @var list<string> */
    private array $providerServiceIds = [];

    /**
     * Registers the provider as a root-safe service reference
     */
    public function registerProvider(string $providerServiceId): void
    {
        if (!in_array($providerServiceId, $this->providerServiceIds, true)) {
            $this->providerServiceIds[] = $providerServiceId;
        }
    }

    /**
     * Returns the service ID of all registered providers
     *
     * @return list<string>
     */
    public function providerServiceIds(): array
    {
        return $this->providerServiceIds;
    }
}
