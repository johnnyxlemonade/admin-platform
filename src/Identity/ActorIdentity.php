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

namespace Lemonade\Admin\Identity;

/**
 * Holds the canonical identity of the application actor
 */
final readonly class ActorIdentity
{
    private function __construct(
        private string $key,
        private int $localUserId,
    ) {}

    public static function local(int $userId): self
    {
        return new self('user:' . $userId, $userId);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function localUserId(): int
    {
        return $this->localUserId;
    }
}
