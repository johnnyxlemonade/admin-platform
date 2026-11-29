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

namespace Lemonade\Admin\Auth\Oidc;

use InvalidArgumentException;

/**
 * Handles the authenticated user identity
 */
final readonly class VerifiedExternalIdentity
{
    /**
     * Sets the data required for user authentication
     * @param list<string> $groups
     */
    public function __construct(
        private string $provider,
        private string $issuer,
        private string $subject,
        private ?string $email,
        private array $groups = [],
        private ?string $firstName = null,
        private ?string $lastName = null,
    ) {
        if (trim($provider) === '' || trim($issuer) === '' || trim($subject) === '') {
            throw new InvalidArgumentException('A verified external identity requires provider, issuer, and subject.');
        }
    }

    /**
     * Returns the source of the verified identity
     */
    public function provider(): string
    {
        return $this->provider;
    }

    /**
     * Determines the issuer status
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * Returns or processes the subject value for identity verification
     */
    public function subject(): string
    {
        return $this->subject;
    }

    /**
     * Returns the email address of the authenticated user
     */
    public function email(): ?string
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

    /**
     * Returns or processes the value of the 'groups' field for identity verification
     * @return list<string>
     */
    public function groups(): array
    {
        return $this->groups;
    }
}
