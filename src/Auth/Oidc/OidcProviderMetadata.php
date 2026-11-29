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
 * Describes the identity data transfer process using OIDC
 */
final readonly class OidcProviderMetadata
{
    /**
     * Sets the data required for user authentication
     * @param list<string> $codeChallengeMethodsSupported
     */
    public function __construct(
        private string $issuer,
        private string $authorizationEndpoint,
        private string $tokenEndpoint,
        private string $jwksUri,
        private array $codeChallengeMethodsSupported,
        private ?string $endSessionEndpoint = null,
    ) {
        if ($issuer === '' || !$this->isHttpsUri($authorizationEndpoint) || !$this->isHttpsUri($tokenEndpoint) || !$this->isHttpsUri($jwksUri) || ($endSessionEndpoint !== null && !$this->isHttpsUri($endSessionEndpoint))) {
            throw new InvalidArgumentException('OIDC provider metadata contains an invalid endpoint.');
        }
    }

    /**
     * Determines the issuer status
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * Returns or processes the value of the authorization endpoint for identity verification
     */
    public function authorizationEndpoint(): string
    {
        return $this->authorizationEndpoint;
    }

    /**
     * Returns or processes the value of the token endpoint for identity verification
     */
    public function tokenEndpoint(): string
    {
        return $this->tokenEndpoint;
    }

    /**
     * Returns or processes the value of jwksUri for identity verification
     */
    public function jwksUri(): string
    {
        return $this->jwksUri;
    }

    /**
     * Returns or processes the value of `codeChallengeMethodsSupported` for identity verification
     * @return list<string>
     */
    public function codeChallengeMethodsSupported(): array
    {
        return $this->codeChallengeMethodsSupported;
    }

    /**
     * Returns or processes the endSessionEndpoint value for identity verification
     */
    public function endSessionEndpoint(): ?string
    {
        return $this->endSessionEndpoint;
    }

    /**
     * Determines the value of isHttpsUri
     */
    private function isHttpsUri(string $uri): bool
    {
        $parts = parse_url($uri);

        return is_array($parts) && ($parts['scheme'] ?? null) === 'https' && isset($parts['host']);
    }
}
