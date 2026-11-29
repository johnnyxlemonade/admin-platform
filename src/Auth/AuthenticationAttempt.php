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

namespace Lemonade\Admin\Auth;

/**
 * Handles the authenticated user identity
 */
final readonly class AuthenticationAttempt
{
    /**
     * Sets the data required for user authentication
     */
    private function __construct(
        private ?AuthenticatedUser $user,
        private bool $inactive,
    ) {}

    /**
     * Returns or processes the `successful` value for authentication verification
     */
    public static function successful(AuthenticatedUser $user): self
    {
        return new self($user, false);
    }

    /**
     * Returns or processes the "invalid" value for authentication verification
     */
    public static function invalid(): self
    {
        return new self(null, false);
    }

    /**
     * Returns or processes the inactive value for authentication verification
     */
    public static function inactive(): self
    {
        return new self(null, true);
    }

    /**
     * Returns the authenticated user
     */
    public function user(): ?AuthenticatedUser
    {
        return $this->user;
    }

    /**
     * Determines the inactive status
     */
    public function isInactive(): bool
    {
        return $this->inactive;
    }
}
