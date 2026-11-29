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

/**
 * Allows an action to determine access to records
 */
interface ModuleActionAccessPolicyInterface
{
    /**
     * Returns an access decision or delegates authorization control to a dispatcher
     */
    public function accessDecision(?int $id): ?bool;
}
