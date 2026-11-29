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
final readonly class OidcVerifiedLogin
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(
        private VerifiedExternalIdentity $identity,
        private string $idToken,
    ) {
        if ($idToken === '') {
            throw new InvalidArgumentException('A verified OIDC login requires an ID token.');
        }
    }

    /**
     * Returns or processes the identity value for identity verification
     */
    public function identity(): VerifiedExternalIdentity
    {
        return $this->identity;
    }

    /**
     * Returns or processes the idToken value for identity verification
     */
    public function idToken(): string
    {
        return $this->idToken;
    }
}
