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

namespace Lemonade\Admin\Authorization;

/**
 * Represents the result of permission synchronization
 */
final readonly class PermissionSyncReport
{
    /** @param list<string> $stale */
    public function __construct(
        private int $inserted,
        private int $updated,
        private int $unchanged,
        private array $stale,
    ) {}

    public function inserted(): int
    {
        return $this->inserted;
    }

    public function updated(): int
    {
        return $this->updated;
    }

    public function unchanged(): int
    {
        return $this->unchanged;
    }

    /** @return list<string> */
    public function stale(): array
    {
        return $this->stale;
    }
}
