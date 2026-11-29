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

namespace Lemonade\Admin\Editor\Contract;

/**
 * Defines the operations that an editor may request from the editorlockbypasspolicy
 */
interface EditorLockBypassPolicyInterface
{
    /**
     * Determines whether the bypass foreign lock is allowed
     */
    public function canBypassForeignLock(int $id): bool;

    /**
     * Determines the canSaveWithoutLock state
     * @param array<string, mixed> $payload
     */
    public function canSaveWithoutLock(int $id, array $payload): bool;
}
