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
 * Allows an action to bypass the lock on a record owned by another user
 */
interface ModuleActionLockBypassPolicyInterface
{
    /**
     * Determines whether the action can bypass a foreign lock
     *
     * @param array<string, mixed> $payload
     */
    public function canBypassForeignLock(?int $id, array $payload): bool;
}
