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
final readonly class AuthenticatedUser
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(
        private int $id,
        private string $email,
        private ?string $firstName = null,
        private ?string $lastName = null,
    ) {}

    /**
     * Returns the identifier of the authenticated user
     */
    public function id(): int
    {
        return $this->id;
    }

    /**
     * Returns the email address of the authenticated user
     */
    public function email(): string
    {
        return $this->email;
    }

    /**
     * Returns or processes the value of firstname for identity verification
     */
    public function firstName(): ?string
    {
        return $this->firstName;
    }

    /**
     * Returns or processes the value of lastname for user authentication
     */
    public function lastName(): ?string
    {
        return $this->lastName;
    }
}
