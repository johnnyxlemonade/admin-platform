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
 * Processes the data required for the administrative editor
 */
final readonly class EditorLockConflictMessage
{
    /**
     * Sets dependencies and validates input values for the object
     * @param array<string, string> $params
     */
    public function __construct(
        public string $key,
        public array $params,
    ) {}
}
