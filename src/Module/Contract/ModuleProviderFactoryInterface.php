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
 * Materializuje sdileny provider pro konkretni databazove definovany modul
 */
interface ModuleProviderFactoryInterface
{
    /**
     * Vrati provider pozadovane capability v aktualnim request scope
     *
     * @param class-string $contract
     */
    public function createProvider(string $moduleCode, string $contract, ?string $action = null): object;
}
