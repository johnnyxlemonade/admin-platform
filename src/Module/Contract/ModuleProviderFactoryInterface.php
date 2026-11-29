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

namespace Lemonade\Admin\Module\Contract;

/**
 * Creates a shared provider for a specific database-defined module
 */
interface ModuleProviderFactoryInterface
{
    /**
     * Returns the required provider within the current request scope
     *
     * @param class-string $contract
     */
    public function createProvider(string $moduleCode, string $contract, ?string $action = null): object;
}
