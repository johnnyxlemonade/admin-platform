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
 * Maps the canonical external identity to the user
 */
final readonly class ExternalIdentityLink
{
    /**
     * Creates a link to a local user
     */
    public function __construct(
        private int $userId,
        private string $providerKey,
        private string $issuer,
        private string $subject,
    ) {}

    /**
     * Returns the local user identifier
     */
    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * Returns the provider's technical key
     */
    public function providerKey(): string
    {
        return $this->providerKey;
    }

    /**
     * Returns the OIDC issuer
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * Returns the OIDC subject
     */
    public function subject(): string
    {
        return $this->subject;
    }
}
