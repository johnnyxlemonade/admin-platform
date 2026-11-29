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

namespace Lemonade\Admin\Tests\Unit\Auth\Config;

use Lemonade\Admin\Auth\Config\AdminAuthConfigDefinition;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Session\Config\SessionConfigDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the declarative host configuration for OIDC administration
 */
final class AdminAuthConfigDefinitionTest extends TestCase
{
    /**
     * Verifies the canonical Admin transport, separate from the host session
     */
    public function testSessionConfigurationUsesCanonicalAdminIdentityAndMaximumLifetime(): void
    {
        $host = SessionConfigDefinition::create()
            ->lifetime(7200)
            ->cookieName('LEMONADE_SESSION')
            ->nativePath('sessions/host')
            ->filePath('sessions/host')
            ->redisPrefix('portal:')
            ->applyTo(SessionConfigDefinition::resolvedDefaults());

        $admin = AdminAuthConfigDefinition::create()->sessionConfiguration($host);

        self::assertSame('LEMONADE_ADMIN_SESSION', $admin->cookie()->name());
        self::assertSame(172800, $admin->lifetime());
        self::assertSame('sessions/admin', $admin->native()->path());
        self::assertSame('sessions/admin', $admin->file()->path());
        self::assertSame('portal:admin:', $admin->redis()->prefix());
        self::assertSame($host->driver(), $admin->driver());
        self::assertSame($host->cookie()->sameSite(), $admin->cookie()->sameSite());
        self::assertSame(7200, $host->lifetime());
        self::assertSame('LEMONADE_SESSION', $host->cookie()->name());
    }

    /**
     * Verifies an optional stricter configuration for the Admin session host application
     */
    public function testSessionConfigurationAcceptsAHostOverrideBelowTheMaximum(): void
    {
        $admin = AdminAuthConfigDefinition::fromArrayData([
            'session' => [
                'cookie_name' => 'CUSTOM_ADMIN_SESSION',
                'lifetime' => 3600,
                'storage_path' => 'sessions/custom-admin',
                'redis_prefix' => 'custom-admin:',
            ],
        ])->sessionConfiguration(SessionConfigDefinition::resolvedDefaults());

        self::assertSame('CUSTOM_ADMIN_SESSION', $admin->cookie()->name());
        self::assertSame(3600, $admin->lifetime());
        self::assertSame('sessions/custom-admin', $admin->native()->path());
        self::assertSame('sessions/custom-admin', $admin->file()->path());
        self::assertSame('custom-admin:', $admin->redis()->prefix());
    }

    /**
     * Verifies that the administrator session lifetime is rejected if it exceeds the absolute limit
     */
    public function testSessionConfigurationRejectsLifetimeAboveTheMaximum(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('172800');

        AdminAuthConfigDefinition::fromArrayData([
            'session' => ['lifetime' => 1987200],
        ])->sessionConfiguration(SessionConfigDefinition::resolvedDefaults());
    }

    /**
     * Verifies that disabled throttling does not require a throttling policy
     */
    public function testDisabledThrottlingDoesNotRequireBucketPolicies(): void
    {
        $configuration = AdminAuthConfigDefinition::fromArrayData([
            'throttling' => ['enabled' => false],
        ])->throttlingConfiguration();

        self::assertFalse($configuration->enabled());
    }

    /**
     * Verifies the canonical policy without host-declared limits
     */
    public function testThrottlingDefaultsToEnabled(): void
    {
        $configuration = AdminAuthConfigDefinition::create()->throttlingConfiguration();

        self::assertTrue($configuration->enabled());
        self::assertSame(20, $configuration->loginIp()->attempts());
        self::assertSame(900, $configuration->loginIp()->windowSeconds());
        self::assertSame(5, $configuration->loginIdentity()->attempts());
        self::assertSame(900, $configuration->loginIdentity()->windowSeconds());
        self::assertSame(20, $configuration->mfaIp()->attempts());
        self::assertSame(900, $configuration->mfaIp()->windowSeconds());
        self::assertSame(5, $configuration->mfaIdentity()->attempts());
        self::assertSame(900, $configuration->mfaIdentity()->windowSeconds());
    }

    /**
     * Verifies a disabled configuration without security credentials
     */
    public function testDisabledConfigurationBootsWithoutCredentials(): void
    {
        $configuration = AdminAuthConfigDefinition::create()->oidcConfiguration($this->routing());

        self::assertFalse($configuration->isEnabled());
        self::assertSame('oidc', $configuration->provider());
    }

    /**
     * Verifies the default callback and logout URL from the host base URL
     */
    public function testEnabledConfigurationBuildsDefaultAdminUrls(): void
    {
        $configuration = $this->definition([
            ...$this->enabledValues(),
            'base_url' => 'https://portal.example.test/',
        ])->oidcConfiguration($this->routing());

        self::assertSame('https://portal.example.test/backoffice/auth/keycloak/callback', $configuration->redirectUri());
        self::assertSame('https://portal.example.test/backoffice/login', $configuration->postLogoutRedirectUri());
        self::assertSame(['openid', 'profile', 'email'], $configuration->scopes());
        self::assertSame(['RS256'], $configuration->allowedIdTokenAlgorithms());
    }

    /**
     * Verifies the explicit callback and logout URL, without deriving them from the base URL
     */
    public function testEnabledConfigurationKeepsExplicitUrls(): void
    {
        $configuration = $this->definition([
            ...$this->enabledValues(),
            'redirect_uri' => 'https://login.example.test/callback',
            'post_logout_redirect_uri' => 'https://portal.example.test/goodbye',
        ])->oidcConfiguration($this->routing());

        self::assertSame('https://login.example.test/callback', $configuration->redirectUri());
        self::assertSame('https://portal.example.test/goodbye', $configuration->postLogoutRedirectUri());
    }

    /**
     * Verifies that group and list OIDC values are preserved from the host configuration
     */
    public function testConfigurationKeepsGroupListAndDefaultRoleValues(): void
    {
        $configuration = $this->definition([
            ...$this->enabledValues(),
            'base_url' => 'https://portal.example.test',
            'required_group' => 'administrators',
            'default_role' => 'editor',
            'scopes' => 'openid profile email profile',
            'allowed_id_token_algorithms' => 'RS256, ES256, RS256',
        ])->oidcConfiguration($this->routing());

        self::assertSame('administrators', $configuration->requiredGroup());
        self::assertSame('editor', $configuration->defaultRole());
        self::assertSame(['openid', 'profile', 'email'], $configuration->scopes());
        self::assertSame(['RS256', 'ES256'], $configuration->allowedIdTokenAlgorithms());
    }

    /**
     * Verifies a fail-fast behavior when the required base URL is missing for the default URI
     */
    public function testEnabledConfigurationRejectsMissingBaseUrlForDerivedUrls(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('base_url');

        $this->definition($this->enabledValues())->oidcConfiguration($this->routing());
    }

    /**
     * Creates a typed definition with OIDC values for a specific test
     *
     * @param array<string,mixed> $oidc
     */
    private function definition(array $oidc): AdminAuthConfigDefinition
    {
        return AdminAuthConfigDefinition::fromArrayData(['oidc' => $oidc]);
    }

    /**
     * Returns the minimum security values for an enabled OIDC provider
     *
     * @return array<string,mixed>
     */
    private function enabledValues(): array
    {
        return [
            'provider' => 'host-provider',
            'enabled' => true,
            'issuer' => 'https://issuer.example.test/realm',
            'client_id' => 'admin-client',
            'client_secret' => 'client-secret',
            'scopes' => ['openid', 'profile', 'email'],
            'required_group' => '',
            'allowed_id_token_algorithms' => ['RS256'],
            'redirect_uri' => '',
            'post_logout_redirect_uri' => '',
        ];
    }

    /**
     * Returns a non-standard admin path for checking derived URLs
     */
    private function routing(): AdminRoutingConfiguration
    {
        return new AdminRoutingConfiguration('/backoffice');
    }
}
