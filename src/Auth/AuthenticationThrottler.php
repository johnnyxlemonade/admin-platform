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

use Lemonade\Admin\Auth\Config\AdminAuthenticationThrottleConfiguration;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Http\Request\HttpRequestInspector;
use Lemonade\Framework\RateLimit\RateLimiterInterface;
use Lemonade\Framework\RateLimit\RateLimitPolicy;
use Lemonade\Framework\RateLimit\RateLimitResult;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Applies the Admin policy to a generic, fixed-window rate limiter
 */
final readonly class AuthenticationThrottler
{
    private const string LOGIN_IP_SCOPE = 'admin-auth.login.ip';
    private const string LOGIN_IDENTITY_SCOPE = 'admin-auth.login.identity';
    private const string MFA_IP_SCOPE = 'admin-auth.mfa.ip';
    private const string MFA_USER_SCOPE = 'admin-auth.mfa.user';

    /**
     * Maintains the state of a table limiter that has been previously determined, when throttling is enabled
     */
    private bool $rateLimitTableExists;

    /**
     * Configures an optional throttling limiter, policy configuration, and the client's canonical resolver
     */
    public function __construct(
        private ?RateLimiterInterface                    $limiter,
        private AdminAuthenticationThrottleConfiguration $configuration,
        private HttpRequestInspector                     $requests,
        ?Database                                        $database,
    ) {
        if (!$this->configuration->hasEnabledBuckets()) {
            $this->rateLimitTableExists = false;

            return;
        }

        if ($this->limiter === null || $database === null) {
            throw new \LogicException('Enabled Admin authentication throttling requires a limiter and database.');
        }

        $this->rateLimitTableExists = $database->tableExists('framework_rate_limit');
    }

    /**
     * Returns the IP address and identity bucket status before local password verification
     */
    public function loginStatus(ServerRequestInterface $request, string $identifier): RateLimitResult
    {
        if (!$this->configuration->hasEnabledBuckets()) {
            return $this->compatibilityBypassResult();
        }

        if (!$this->rateLimitTableExists) {
            return $this->compatibilityBypassResult($this->configuration->loginIp(), $this->configuration->loginIdentity());
        }

        return $this->decision($this->loginResults($request, $identifier, false));
    }

    /**
     * Records a failed local login attempt in both the IP and identity bucket
     */
    public function failedLogin(ServerRequestInterface $request, string $identifier): RateLimitResult
    {
        if (!$this->configuration->hasEnabledBuckets()) {
            return $this->compatibilityBypassResult();
        }

        if (!$this->rateLimitTableExists) {
            return $this->compatibilityBypassResult($this->configuration->loginIp(), $this->configuration->loginIdentity());
        }

        return $this->decision($this->loginResults($request, $identifier, true));
    }

    /**
     * Removes the login identity after a successful local password verification
     */
    public function clearLoginIdentity(string $identifier): void
    {
        if ($this->configuration->loginIdentityEnabled() && $this->rateLimitTableExists) {
            $this->limiter()->clear($this->loginIdentityKey($identifier));
        }
    }

    /**
     * Returns the IP address and user bucket status before MFA code verification
     */
    public function mfaStatus(ServerRequestInterface $request, int $userId): RateLimitResult
    {
        if (!$this->configuration->hasEnabledBuckets()) {
            return $this->compatibilityBypassResult();
        }

        if (!$this->rateLimitTableExists) {
            return $this->compatibilityBypassResult($this->configuration->mfaIp(), $this->configuration->mfaIdentity());
        }

        return $this->decision($this->mfaResults($request, $userId, false));
    }

    /**
     * Records the failed MFA code in both the IP and user bucket
     */
    public function failedMfa(ServerRequestInterface $request, int $userId): RateLimitResult
    {
        if (!$this->configuration->hasEnabledBuckets()) {
            return $this->compatibilityBypassResult();
        }

        if (!$this->rateLimitTableExists) {
            return $this->compatibilityBypassResult($this->configuration->mfaIp(), $this->configuration->mfaIdentity());
        }

        return $this->decision($this->mfaResults($request, $userId, true));
    }

    /**
     * Removes the user's MFA bucket after a successful MFA challenge
     */
    public function clearMfaUser(int $userId): void
    {
        if ($this->configuration->mfaIdentityEnabled() && $this->rateLimitTableExists) {
            $this->limiter()->clear($this->mfaUserKey($userId));
        }
    }

    /**
     * Creates an allowed result corresponding to empty buckets before applying the migration
     */
    private function compatibilityBypassResult(RateLimitPolicy ...$policies): RateLimitResult
    {
        $remaining = PHP_INT_MAX;

        foreach ($policies as $policy) {
            $remaining = min($remaining, $policy->attempts());
        }

        return new RateLimitResult(
            allowed: true,
            remaining: $remaining === PHP_INT_MAX ? 0 : $remaining,
            retryAfterSeconds: 0,
        );
    }

    /**
     * Returns the status or hit count only for enabled login buckets
     *
     * @return list<RateLimitResult>
     */
    private function loginResults(ServerRequestInterface $request, string $identifier, bool $hit): array
    {
        $results = [];
        if ($this->configuration->loginIpEnabled()) {
            $results[] = $hit
                ? $this->limiter()->hit($this->loginIpKey($request), self::LOGIN_IP_SCOPE, $this->configuration->loginIp())
                : $this->limiter()->status($this->loginIpKey($request), self::LOGIN_IP_SCOPE, $this->configuration->loginIp());
        }
        if ($this->configuration->loginIdentityEnabled()) {
            $results[] = $hit
                ? $this->limiter()->hit($this->loginIdentityKey($identifier), self::LOGIN_IDENTITY_SCOPE, $this->configuration->loginIdentity())
                : $this->limiter()->status($this->loginIdentityKey($identifier), self::LOGIN_IDENTITY_SCOPE, $this->configuration->loginIdentity());
        }

        return $results;
    }

    /**
     * Returns the status or hit only for enabled MFA buckets
     *
     * @return list<RateLimitResult>
     */
    private function mfaResults(ServerRequestInterface $request, int $userId, bool $hit): array
    {
        $results = [];
        if ($this->configuration->mfaIpEnabled()) {
            $results[] = $hit
                ? $this->limiter()->hit($this->mfaIpKey($request), self::MFA_IP_SCOPE, $this->configuration->mfaIp())
                : $this->limiter()->status($this->mfaIpKey($request), self::MFA_IP_SCOPE, $this->configuration->mfaIp());
        }
        if ($this->configuration->mfaIdentityEnabled()) {
            $results[] = $hit
                ? $this->limiter()->hit($this->mfaUserKey($userId), self::MFA_USER_SCOPE, $this->configuration->mfaIdentity())
                : $this->limiter()->status($this->mfaUserKey($userId), self::MFA_USER_SCOPE, $this->configuration->mfaIdentity());
        }

        return $results;
    }

    /**
     * Returns the limiter that is only available when throttling is enabled
     */
    private function limiter(): RateLimiterInterface
    {
        if ($this->limiter === null) {
            throw new \LogicException('Admin authentication throttler is disabled.');
        }

        return $this->limiter;
    }

    /**
     * Creates an opaque IP bucket with a secure fallback for missing addresses
     */
    private function loginIpKey(ServerRequestInterface $request): string
    {
        return 'admin-auth:login:ip:' . $this->clientIp($request);
    }

    /**
     * Creates an opaque identity bucket with the same normalization as the local provider
     */
    private function loginIdentityKey(string $identifier): string
    {
        return 'admin-auth:login:identity:' . LocalAuthenticationProvider::normalizeEmail($identifier);
    }

    /**
     * Creates an opaque IP bucket MFA challenge
     */
    private function mfaIpKey(ServerRequestInterface $request): string
    {
        return 'admin-auth:mfa:ip:' . $this->clientIp($request);
    }

    /**
     * Creates an opaque user MFA challenge bucket
     */
    private function mfaUserKey(int $userId): string
    {
        return 'admin-auth:mfa:user:' . $userId;
    }

    /**
     * Returns the canonical client IP address or a shared fallback bucket
     */
    private function clientIp(ServerRequestInterface $request): string
    {
        return $this->requests->clientIp($request) ?? 'unknown';
    }

    /**
     * Constructs a single response from independent policy buckets
     *
     * @param list<RateLimitResult> $results
     */
    private function decision(array $results): RateLimitResult
    {
        $allowed = true;
        $remaining = PHP_INT_MAX;
        $retryAfterSeconds = 0;

        foreach ($results as $result) {
            if (!$result->allowed()) {
                $allowed = false;
                $retryAfterSeconds = max($retryAfterSeconds, $result->retryAfterSeconds());
            }

            $remaining = min($remaining, $result->remaining());
        }

        return new RateLimitResult(
            allowed: $allowed,
            remaining: $remaining === PHP_INT_MAX ? 0 : $remaining,
            retryAfterSeconds: $allowed ? 0 : $retryAfterSeconds,
        );
    }
}
