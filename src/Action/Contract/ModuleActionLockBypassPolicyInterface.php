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
 * Umoznuje akci obejit zamek zaznamu vlastneny jinym uzivatelem
 */
interface ModuleActionLockBypassPolicyInterface
{
    /**
     * Urci zda muze akce obejit cizi zamek
     *
     * @param array<string, mixed> $payload
     */
    public function canBypassForeignLock(?int $id, array $payload): bool;
}
