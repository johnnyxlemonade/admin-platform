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
 * Carries the verified configuration of a single OIDC provider
 */
final readonly class OidcProviderConfiguration
{
    /**
     * Configures runtime values for the OIDC provider
     *
     * @param list<string> $scopes
     * @param list<string> $allowedIdTokenAlgorithms
     */
    public function __construct(
        private string $provider,
        private bool $enabled,
        private string $issuer,
        private string $clientId,
        private string $clientSecret,
        private string $redirectUri,
        private array $scopes,
        private ?string $requiredGroup,
        private array $allowedIdTokenAlgorithms,
        private string $postLogoutRedirectUri,
        private ?string $defaultRole = null,
    ) {
        if (trim($provider) === '') {
            throw new InvalidArgumentException('OIDC provider identifier must not be empty.');
        }
        if (!$enabled) {
            return;
        }
        if (!str_starts_with($issuer, 'https://') || $clientId === '' || $clientSecret === '' || !$this->isAbsoluteHttpUri($redirectUri) || !$this->isAbsoluteHttpUri($postLogoutRedirectUri)) {
            throw new InvalidArgumentException('An enabled OIDC provider requires issuer, client credentials, and absolute redirect URIs.');
        }
        if (!in_array('openid', $scopes, true) || $allowedIdTokenAlgorithms === []) {
            throw new InvalidArgumentException('An enabled OIDC provider requires the openid scope and at least one allowed ID token algorithm.');
        }
    }

    /**
     * Returns the technical code for the OIDC provider
     */
    public function provider(): string
    {
        return $this->provider;
    }

    /**
     * Determine whether the OIDC provider is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Returns the issuer used for token validation
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * Returns the OIDC application client identifier
     */
    public function clientId(): string
    {
        return $this->clientId;
    }

    /**
     * Returns the OIDC application's client secret
     */
    public function clientSecret(): string
    {
        return $this->clientSecret;
    }

    /**
     * Returns the absolute callback URL
     */
    public function redirectUri(): string
    {
        return $this->redirectUri;
    }

    /**
     * Returns the scopes required during OIDC authorization
     *
     * @return list<string>
     */
    public function scopes(): array
    {
        return $this->scopes;
    }

    /**
     * Returns the optional group required for access
     */
    public function requiredGroup(): ?string
    {
        return $this->requiredGroup;
    }

    /**
     * Returns the allowed ID token algorithms
     *
     * @return list<string>
     */
    public function allowedIdTokenAlgorithms(): array
    {
        return $this->allowedIdTokenAlgorithms;
    }

    /**
     * Returns the absolute logout redirect URI after OIDC logout
     */
    public function postLogoutRedirectUri(): string
    {
        return $this->postLogoutRedirectUri;
    }

    /**
     * Returns an optional role for an OIDC account without any assignment
     */
    public function defaultRole(): ?string
    {
        return $this->defaultRole;
    }

    /**
     * Verifies an absolute HTTP or HTTPS URL
     */
    private function isAbsoluteHttpUri(string $uri): bool
    {
        $parts = parse_url($uri);

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array($parts['scheme'], ['http', 'https'], true);
    }
}
