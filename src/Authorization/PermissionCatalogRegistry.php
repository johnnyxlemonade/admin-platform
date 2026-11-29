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

namespace Lemonade\Admin\Authorization;

/**
 * Holds the catalog of available permissions
 */
final class PermissionCatalogRegistry
{
    /** @var array<string, PermissionDefinition> */
    private array $definitions = [];

    public function register(PermissionDefinition ...$definitions): void
    {
        foreach ($definitions as $definition) {
            $this->definitions[$definition->code()] = $definition;
        }
    }

    /** @return list<PermissionDefinition> */
    public function all(): array
    {
        return array_values($this->definitions);
    }

    public function definition(string $code): ?PermissionDefinition
    {
        return $this->definitions[$code] ?? null;
    }
}
