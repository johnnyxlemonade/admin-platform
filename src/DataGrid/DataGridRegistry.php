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

namespace Lemonade\Admin\DataGrid;

/**
 * Registers data table provider service IDs
 */
final class DataGridRegistry
{
    /** @var array<string, string> */
    private array $providers = [];

    /**
     * Registers the grid provider service ID for the module
     */
    public function register(string $moduleCode, string $providerServiceId): void
    {
        $this->providers[$moduleCode] = $providerServiceId;
    }

    /**
     * Determines whether a module has a registered grid
     */
    public function has(string $moduleCode): bool
    {
        return isset($this->providers[$moduleCode]);
    }

    /**
     * Returns the service ID of the grid provider module
     */
    public function providerServiceId(string $moduleCode): string
    {
        return $this->providers[$moduleCode];
    }

    /**
     * Returns the sorted module codes
     *
     * @return list<string>
     */
    public function moduleCodes(): array
    {
        $codes = array_keys($this->providers);
        sort($codes);

        return $codes;
    }
}
