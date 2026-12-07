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

use InvalidArgumentException;

/**
 * Describes a permission and its dependencies
 */
final readonly class PermissionDefinition
{
    public function __construct(
        private string $code,
        private string $moduleCode,
        private string $nameKey,
        private PermissionDelegation $delegation = PermissionDelegation::Normally,
        /** @var list<string> $requires */
        private array $requires = [],
    ) {
        if ($code === '' || preg_match('/\s/', $code) === 1) {
            throw new InvalidArgumentException('Permission code must be non-empty and must not contain whitespace.');
        }
        foreach ($requires as $requiredCode) {
            if ($requiredCode === '' || preg_match('/\s/', $requiredCode) === 1) {
                throw new InvalidArgumentException('Required permission code must be non-empty and must not contain whitespace.');
            }
        }
    }

    public function code(): string
    {
        return $this->code;
    }

    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    public function nameKey(): string
    {
        return $this->nameKey;
    }

    public function delegation(): PermissionDelegation
    {
        return $this->delegation;
    }

    /** @return list<string> */
    public function requires(): array
    {
        return array_values(array_unique($this->requires));
    }
}
