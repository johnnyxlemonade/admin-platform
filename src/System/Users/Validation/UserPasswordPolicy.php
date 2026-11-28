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

namespace Lemonade\Admin\System\Users\Validation;

/**
 * Defines the canonical password requirements for Admin users
 */
final class UserPasswordPolicy
{
    public const int MIN_LENGTH = 12;

    /**
     * Prevents instantiation of the shared policy definition
     */
    private function __construct() {}

    /**
     * Reports whether a password satisfies the canonical minimum length
     */
    public static function accepts(string $password): bool
    {
        return mb_strlen($password, 'UTF-8') >= self::MIN_LENGTH;
    }
}
