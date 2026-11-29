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

namespace Lemonade\Admin\Presentation;

use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Generates short initials for the logged-in user's avatar
 */
final readonly class AdminAvatarInitials
{
    /**
     * Returns the initials from the available data of the logged-in user
     */
    public static function resolve(?AuthenticatedUser $user): string
    {
        return self::fromValues(
            firstName: $user?->firstName(),
            lastName: $user?->lastName(),
            displayName: null,
            email: $user?->email(),
        );
    }

    /**
     * Selects initials from the name, displayed name, or email address
     */
    public static function fromValues(?string $firstName, ?string $lastName, ?string $displayName, ?string $email): string
    {
        $firstName = self::normalize($firstName);
        $lastName = self::normalize($lastName);
        if ($firstName !== '' && $lastName !== '') {
            return self::initial($firstName) . self::initial($lastName);
        }

        if ($firstName !== '') {
            return self::initial($firstName);
        }

        if ($lastName !== '') {
            return self::initial($lastName);
        }

        $displayNameParts = self::words($displayName);
        if (count($displayNameParts) >= 2) {
            return self::initial($displayNameParts[0]) . self::initial($displayNameParts[array_key_last($displayNameParts)]);
        }

        if ($displayNameParts !== []) {
            return self::initial($displayNameParts[0]);
        }

        $email = self::normalize($email);
        if ($email !== '') {
            return self::initial(explode('@', $email, 2)[0]);
        }

        return '?';
    }

    /**
     * Splits the normalized displayed name into words
     *
     * @return list<string>
     */
    private static function words(?string $value): array
    {
        $value = self::normalize($value);
        if ($value === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? [] : $words;
    }

    /**
     * Removes whitespace from the optional value
     */
    private static function normalize(?string $value): string
    {
        return trim((string) $value);
    }

    /**
     * Returns the first character in uppercase
     */
    private static function initial(string $value): string
    {
        return mb_strtoupper(mb_substr($value, 0, 1, 'UTF-8'), 'UTF-8');
    }
}
