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

namespace Lemonade\Admin\Editor\Lock;

/**
 * Defines the operations that the editor may request from the editorlockconflictmessageprovider
 */
interface EditorLockConflictMessageProviderInterface
{
    /**
     * Handles the lockconflictmessage value in the editor configuration
     */
    public function editorOpenLockConflictMessage(int $entityId, EditorLockOwner $owner): ?EditorLockConflictMessage;
}
