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

namespace Lemonade\Admin\Tests\Unit\Auth;

use InvalidArgumentException;
use Lemonade\Admin\Auth\Oidc\OidcProviderConfiguration;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the integrity of the generic OIDC configuration for the Admin package
 */
final class OidcProviderConfigurationTest extends TestCase
{
    /**
     * Verifies that a disabled provider does not require any security credentials
     */
    public function testDisabledProviderDoesNotRequireCredentials(): void
    {
        $configuration = new OidcProviderConfiguration('provider-a', false, '', '', '', '', [], null, [], '');

        self::assertSame('provider-a', $configuration->provider());
        self::assertFalse($configuration->isEnabled());
    }

    /**
     * Verifies that the enabled provider retains its explicit redirect URI and security settings
     */
    public function testEnabledProviderKeepsItsExplicitRedirectUriAndSecuritySettings(): void
    {
        $configuration = new OidcProviderConfiguration(
            'provider-a',
            true,
            'https://issuer.example.test/realm',
            'admin-client',
            'client-secret',
            'https://host.example.test/backoffice/auth/keycloak/callback',
            ['openid', 'profile', 'email'],
            'administrators',
            ['RS256'],
            'https://host.example.test/backoffice/login',
            'editor',
        );

        self::assertTrue($configuration->isEnabled());
        self::assertSame('https://host.example.test/backoffice/auth/keycloak/callback', $configuration->redirectUri());
        self::assertSame(['openid', 'profile', 'email'], $configuration->scopes());
        self::assertSame('administrators', $configuration->requiredGroup());
        self::assertSame(['RS256'], $configuration->allowedIdTokenAlgorithms());
        self::assertSame('https://host.example.test/backoffice/login', $configuration->postLogoutRedirectUri());
        self::assertSame('editor', $configuration->defaultRole());
    }

    /**
     * Rejects an enabled provider if the required OpenID scope is missing
     */
    public function testEnabledProviderRejectsMissingOpenIdScope(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OidcProviderConfiguration(
            'provider-a',
            true,
            'https://issuer.example.test/realm',
            'admin-client',
            'client-secret',
            'https://host.example.test/backoffice/auth/keycloak/callback',
            ['profile', 'email'],
            null,
            ['RS256'],
            'https://host.example.test/backoffice/login',
        );
    }

    /**
     * Rejects relative callback URI for the enabled provider
     */
    public function testEnabledProviderRejectsRelativeRedirectUri(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OidcProviderConfiguration(
            'provider-a',
            true,
            'https://issuer.example.test/realm',
            'admin-client',
            'client-secret',
            '/backoffice/auth/keycloak/callback',
            ['openid'],
            null,
            ['RS256'],
            'https://host.example.test/backoffice/login',
        );
    }

    /**
     * Rejects relative post-logout redirect URI for the enabled provider
     */
    public function testEnabledProviderRejectsRelativePostLogoutRedirectUri(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OidcProviderConfiguration(
            'provider-a',
            true,
            'https://issuer.example.test/realm',
            'admin-client',
            'client-secret',
            'https://host.example.test/backoffice/auth/keycloak/callback',
            ['openid'],
            null,
            ['RS256'],
            '/backoffice/login',
        );
    }
}
