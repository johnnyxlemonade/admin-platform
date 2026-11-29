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

namespace Lemonade\Admin\Auth\Config;

use InvalidArgumentException;
use Lemonade\Admin\Auth\Mfa\AdminMfaConfiguration;
use Lemonade\Admin\Auth\Oidc\OidcProviderConfiguration;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Core\Config\Definition\AbstractConfigDefinition;
use Lemonade\Framework\Session\Config\SessionConfig;
use Lemonade\Framework\Session\Config\SessionConfigDefinition;

/**
 * Converts the declared host configuration into runtime administration authentication
 *
 * The host maps the admin_auth YAML module in its ConfigMap
 * AdminAuthRuntimeServiceProvider uses the loaded definition. Admin Platform owns the session security policy and
 * the host can only make that policy stricter
 */
final class AdminAuthConfigDefinition extends AbstractConfigDefinition
{
    public const int MAXIMUM_SESSION_LIFETIME_SECONDS = 172800;

    private const string SESSION_COOKIE_NAME = 'LEMONADE_ADMIN_SESSION';
    private const string SESSION_STORAGE_PATH = 'sessions/admin';

    /**
     * Creates a disabled default OIDC configuration for local login
     */
    public static function create(): self
    {
        return new self();
    }

    /**
     * Returns a stable authentication configuration key
     */
    public static function moduleKey(): string
    {
        return 'admin_auth';
    }

    /**
     * Derives an isolated admin session from the backend selected by the host application
     */
    public function sessionConfiguration(SessionConfig $hostConfiguration): SessionConfig
    {
        $session = $this->sessionValues();

        return SessionConfigDefinition::create()
            ->cookieName($this->sessionString($session, 'cookie_name', self::SESSION_COOKIE_NAME))
            ->lifetime($this->sessionLifetime($session))
            ->nativePath($this->sessionString($session, 'storage_path', self::SESSION_STORAGE_PATH))
            ->filePath($this->sessionString($session, 'storage_path', self::SESSION_STORAGE_PATH))
            ->redisPrefix($this->sessionString(
                $session,
                'redis_prefix',
                $hostConfiguration->redis()->prefix() . 'admin:',
            ))
            ->applyTo($hostConfiguration);
    }

    /**
     * Constructs a verified configuration for a single OIDC administrator provider
     */
    public function oidcConfiguration(AdminRoutingConfiguration $routing): OidcProviderConfiguration
    {
        $oidc = $this->oidcValues();
        $enabled = $this->boolean($oidc, 'enabled', false);
        $baseUrl = rtrim($this->string($oidc, 'base_url'), '/');
        $redirectUri = $this->string($oidc, 'redirect_uri');
        $postLogoutRedirectUri = $this->string($oidc, 'post_logout_redirect_uri');

        if ($enabled && $baseUrl === '' && ($redirectUri === '' || $postLogoutRedirectUri === '')) {
            throw new \InvalidArgumentException('Enabled OIDC requires base_url when callback or post-logout URL is not explicit.');
        }

        return new OidcProviderConfiguration(
            provider: $this->string($oidc, 'provider', 'oidc'),
            enabled: $enabled,
            issuer: $this->string($oidc, 'issuer'),
            clientId: $this->string($oidc, 'client_id'),
            clientSecret: $this->string($oidc, 'client_secret'),
            redirectUri: $redirectUri === '' ? $baseUrl . $routing->path('/auth/keycloak/callback') : $redirectUri,
            scopes: $this->stringList($oidc, 'scopes'),
            requiredGroup: $this->nullableString($oidc, 'required_group'),
            allowedIdTokenAlgorithms: $this->stringList($oidc, 'allowed_id_token_algorithms'),
            postLogoutRedirectUri: $postLogoutRedirectUri === '' ? $baseUrl . $routing->path('/login') : $postLogoutRedirectUri,
            defaultRole: $this->nullableString($oidc, 'default_role'),
        );
    }

    /**
     * Constructs a locally-declared TOTP policy based on the administrator's configuration
     */
    public function mfaConfiguration(): AdminMfaConfiguration
    {
        $mfa = $this->toArray()['mfa'] ?? [];
        if (!is_array($mfa)) {
            throw new \InvalidArgumentException('Admin auth MFA configuration must be a mapping.');
        }

        return new AdminMfaConfiguration(
            localRequirement: $this->string($mfa, 'local_requirement', 'disabled'),
            issuer: $this->nullableString($mfa, 'issuer'),
            encryptionKey: $this->nullableString($mfa, 'encryption_key'),
        );
    }

    /**
     * Constructs an admin policy with an optional host, specified via a disabled setting
     */
    public function throttlingConfiguration(): AdminAuthenticationThrottleConfiguration
    {
        $throttling = $this->toArray()['throttling'] ?? [];
        if (!is_array($throttling)) {
            throw new \InvalidArgumentException('Admin auth throttling configuration must be a mapping.');
        }

        $enabled = $this->boolean($throttling, 'enabled', true);
        if (!$enabled) {
            return AdminAuthenticationThrottleConfiguration::disabled();
        }

        return AdminAuthenticationThrottleConfiguration::defaults(
            loginIpEnabled: $this->bucketEnabled($throttling, 'login', 'ip'),
            loginIdentityEnabled: $this->bucketEnabled($throttling, 'login', 'identity'),
            mfaIpEnabled: $this->bucketEnabled($throttling, 'mfa', 'ip'),
            mfaIdentityEnabled: $this->bucketEnabled($throttling, 'mfa', 'identity'),
        );
    }

    /**
     * Returns the OIDC value mapping or indicates an invalid configuration
     *
     * @return array<string,mixed>
     */
    private function oidcValues(): array
    {
        $oidc = $this->toArray()['oidc'] ?? [];
        if (!is_array($oidc)) {
            throw new \InvalidArgumentException('Admin auth OIDC configuration must be a mapping.');
        }

        /** @var array<string,mixed> $oidc */
        return $oidc;
    }

    /**
     * Returns the mapping of the Admin session transport configuration
     *
     * @return array<string,mixed>
     */
    private function sessionValues(): array
    {
        $session = $this->toArray()['session'] ?? [];
        if (!is_array($session)) {
            throw new InvalidArgumentException('Admin auth session configuration must be a mapping.');
        }

        /** @var array<string,mixed> $session */
        return $session;
    }

    /**
     * Returns a positive Admin lifetime that does not exceed the canonical absolute maximum
     *
     * @param array<string,mixed> $session
     */
    private function sessionLifetime(array $session): int
    {
        $lifetime = $session['lifetime'] ?? self::MAXIMUM_SESSION_LIFETIME_SECONDS;
        if (!is_int($lifetime) || $lifetime < 1 || $lifetime > self::MAXIMUM_SESSION_LIFETIME_SECONDS) {
            throw new InvalidArgumentException(sprintf(
                'Admin session lifetime must be between 1 and %d seconds.',
                self::MAXIMUM_SESSION_LIFETIME_SECONDS,
            ));
        }

        return $lifetime;
    }

    /**
     * Returns a non-empty text value for the Admin session transport configuration
     *
     * @param array<string,mixed> $session
     */
    private function sessionString(array $session, string $key, string $default): string
    {
        $value = $session[$key] ?? $default;
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(sprintf(
                'Admin session configuration value "%s" must be a non-empty string.',
                $key,
            ));
        }

        return trim($value);
    }

    /**
     * Returns the configuration text value, optionally with a default text
     *
     * @param array<string,mixed> $values
     */
    private function string(array $values, string $key, string $default = ''): string
    {
        $value = $values[$key] ?? $default;
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('Admin auth OIDC value "%s" must be a string.', $key));
        }

        return trim($value);
    }

    /**
     * Returns a boolean value representing the Admin Auth configuration, with an optional default state
     *
     * @param array<string,mixed> $values
     */
    private function boolean(array $values, string $key, bool $default): bool
    {
        $value = $values[$key] ?? $default;
        if (!is_bool($value)) {
            throw new \InvalidArgumentException(sprintf('Admin auth configuration value "%s" must be a boolean.', $key));
        }

        return $value;
    }

    /**
     * Returns whether a specific bucket is enabled, with a default value of true
     *
     * @param array<string,mixed> $throttling
     */
    private function bucketEnabled(array $throttling, string $flow, string $bucket): bool
    {
        $flowValues = $throttling[$flow] ?? [];
        if (!is_array($flowValues)) {
            throw new \InvalidArgumentException('Admin auth throttling flow must be a mapping.');
        }
        $bucketValues = $flowValues[$bucket] ?? [];
        if (!is_array($bucketValues)) {
            throw new \InvalidArgumentException('Admin auth throttling bucket must be a mapping.');
        }

        return $this->boolean($bucketValues, 'enabled', true);
    }

    /**
     * Returns an empty string as null for an optional OIDC group
     *
     * @param array<string,mixed> $values
     */
    private function nullableString(array $values, string $key): ?string
    {
        $value = $this->string($values, $key);

        return $value === '' ? null : $value;
    }

    /**
     * Returns a list of text values for the OIDC configuration from a YAML list or environment
     *
     * @param array<string,mixed> $values
     * @return list<string>
     */
    private function stringList(array $values, string $key): array
    {
        $value = $values[$key] ?? [];
        if (is_string($value)) {
            $splitValues = preg_split('/[\s,]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
            $value = $splitValues === false ? [] : $splitValues;
        }
        if (!is_array($value) || !array_is_list($value)) {
            throw new \InvalidArgumentException(sprintf('Admin auth OIDC value "%s" must be a list or whitespace-separated string.', $key));
        }

        $items = [];
        foreach ($value as $item) {
            if (!is_string($item) || trim($item) === '') {
                throw new \InvalidArgumentException(sprintf('Admin auth OIDC list "%s" must contain non-empty strings.', $key));
            }
            $items[] = trim($item);
        }

        return array_values(array_unique($items));
    }
}
