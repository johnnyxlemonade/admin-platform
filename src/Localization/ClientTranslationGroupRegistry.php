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

namespace Lemonade\Admin\Localization;

use InvalidArgumentException;

/**
 * Registers translation groups exposed to the administrator client
 */
final class ClientTranslationGroupRegistry
{
    /** @var array<string, true> */
    private array $groups = ['admin' => true];

    /**
     * Registers a valid translation group for client export
     */
    public function register(string $group): void
    {
        $group = trim($group);
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $group) !== 1) {
            throw new InvalidArgumentException('Client translation group must be a normalized group name.');
        }

        $this->groups[$group] = true;
    }

    /**
     * Determines whether the translation group is registered
     */
    public function has(string $group): bool
    {
        return isset($this->groups[$group]);
    }

    /**
     * Returns a list of registered translation groups, sorted alphabetically
     *
     * @return list<string>
     */
    public function groups(): array
    {
        $groups = array_keys($this->groups);
        sort($groups);

        return $groups;
    }
}
