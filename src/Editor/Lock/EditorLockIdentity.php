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

use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Processes the data required for the administrative editor
 */
final readonly class EditorLockIdentity
{
    /**
     * Sets dependencies and validates input values for the object
     */
    private function __construct(private string $key, private int $localUserId) {}

    /**
     * Processes the value of `local` in the editor configuration
     */
    public static function local(AuthenticatedUser $user): self
    {
        return new self('user:' . $user->id(), $user->id());
    }

    /**
     * Processes the value of the key in the editor configuration
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Processes the localUserId value in the editor configuration
     */
    public function localUserId(): int
    {
        return $this->localUserId;
    }
}
