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

namespace Lemonade\Admin\Action\Contract;

use Lemonade\Admin\Action\ModuleActionResult;

/**
 * Allows a module to perform an action on a record
 */
interface ModuleActionHandlerInterface
{
    /**
     * Executes the action and returns its result
     *
     * @param array<string, mixed> $payload
     */
    public function execute(?int $id, array $payload): ModuleActionResult;
}
