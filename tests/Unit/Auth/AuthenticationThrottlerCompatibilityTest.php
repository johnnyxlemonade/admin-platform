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

use Lemonade\Admin\Auth\AuthenticationThrottler;
use Lemonade\Admin\Auth\Config\AdminAuthenticationThrottleConfiguration;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\Exception\DatabaseException;
use Lemonade\Framework\Http\Request\HttpRequestInspector;
use Lemonade\Framework\RateLimit\RateLimiterInterface;
use Lemonade\Framework\RateLimit\RateLimitPolicy;
use Lemonade\Framework\RateLimit\RateLimitResult;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

/**
 * Verifies compatibility with the rate limiter before applying the Admin rate limit migration
 */
final class AuthenticationThrottlerCompatibilityTest extends TestCase
{
    /**
     * Verifies that a missing limiter schema does not block login status, hit, or clear operations
     */
    public function testMissingSchemaBypassesAllLoginLimiterOperations(): void
    {
        $limiter = $this->createMock(RateLimiterInterface::class);
        $limiter->expects(self::never())->method('status');
        $limiter->expects(self::never())->method('hit');
        $limiter->expects(self::never())->method('clear');
        $throttler = $this->throttler($limiter, tableExists: false);
        $request = new ServerRequest('POST', '/admin/login');

        $status = $throttler->loginStatus($request, 'root@example.test');
        $failedAttempt = $throttler->failedLogin($request, 'root@example.test');

        self::assertTrue($status->allowed());
        self::assertSame(5, $status->remaining());
        self::assertTrue($failedAttempt->allowed());
        self::assertSame(5, $failedAttempt->remaining());
        $throttler->clearLoginIdentity('root@example.test');
    }

    /**
     * Verifies that a missing schema does not block MFA status, hit, or clear operations
     */
    public function testMissingSchemaBypassesAllMfaLimiterOperations(): void
    {
        $limiter = $this->createMock(RateLimiterInterface::class);
        $limiter->expects(self::never())->method('status');
        $limiter->expects(self::never())->method('hit');
        $limiter->expects(self::never())->method('clear');
        $throttler = $this->throttler($limiter, tableExists: false);
        $request = new ServerRequest('POST', '/admin/login/mfa');

        $status = $throttler->mfaStatus($request, 42);
        $failedAttempt = $throttler->failedMfa($request, 42);

        self::assertTrue($status->allowed());
        self::assertSame(5, $status->remaining());
        self::assertTrue($failedAttempt->allowed());
        self::assertSame(5, $failedAttempt->remaining());
        $throttler->clearMfaUser(42);
    }

    /**
     * Verifies that disabled throttling does not read the schema or use a limiter
     */
    public function testDisabledThrottlingBypassesAllOperationsWithoutStorageDependencies(): void
    {
        $throttler = new AuthenticationThrottler(
            limiter: null,
            configuration: AdminAuthenticationThrottleConfiguration::disabled(),
            requests: new HttpRequestInspector(),
            database: null,
        );
        $request = new ServerRequest('POST', '/admin/login');

        self::assertTrue($throttler->loginStatus($request, 'root@example.test')->allowed());
        self::assertTrue($throttler->failedLogin($request, 'root@example.test')->allowed());
        $throttler->clearLoginIdentity('root@example.test');
        self::assertTrue($throttler->mfaStatus($request, 42)->allowed());
        self::assertTrue($throttler->failedMfa($request, 42)->allowed());
        $throttler->clearMfaUser(42);
    }

    /**
     * Verifies that after migrating the Auth policy, a limiter is used for both login and MFA flows
     */
    public function testPresentSchemaUsesLimiterForLoginAndMfaOperations(): void
    {
        $limiter = $this->createMock(RateLimiterInterface::class);
        $limiter->expects(self::exactly(4))
            ->method('status')
            ->willReturn(new RateLimitResult(true, 5, 0));
        $limiter->expects(self::exactly(4))
            ->method('hit')
            ->willReturn(new RateLimitResult(true, 4, 0));
        $limiter->expects(self::exactly(2))
            ->method('clear');
        $throttler = $this->throttler($limiter);
        $request = new ServerRequest('POST', '/admin/login');

        self::assertTrue($throttler->loginStatus($request, 'root@example.test')->allowed());
        self::assertTrue($throttler->failedLogin($request, 'root@example.test')->allowed());
        $throttler->clearLoginIdentity('root@example.test');
        self::assertTrue($throttler->mfaStatus($request, 42)->allowed());
        self::assertTrue($throttler->failedMfa($request, 42)->allowed());
        $throttler->clearMfaUser(42);
    }

    public function testFailedAttemptsUseOnlyTheirExplicitSafeScopes(): void
    {
        $scopes = [];
        $limiter = $this->createMock(RateLimiterInterface::class);
        $limiter->expects(self::exactly(4))
            ->method('hit')
            ->willReturnCallback(static function (string $key, string $scope, RateLimitPolicy $policy) use (&$scopes): RateLimitResult {
                unset($key, $policy);
                $scopes[] = $scope;

                return new RateLimitResult(true, 4, 0);
            });
        $throttler = $this->throttler($limiter);
        $request = new ServerRequest('POST', '/admin/login');

        $throttler->failedLogin($request, 'root@example.test');
        self::assertSame(['admin-auth.login.ip', 'admin-auth.login.identity'], $scopes);

        $throttler->failedMfa($request, 42);

        self::assertSame(['admin-auth.login.ip', 'admin-auth.login.identity', 'admin-auth.mfa.ip', 'admin-auth.mfa.user'], $scopes);
    }

    /**
     * Verifies that a runtime limiter error does not change the fail-closed behavior
     */
    public function testStorageFailureForExistingSchemaIsNotBypassed(): void
    {
        $limiter = self::createStub(RateLimiterInterface::class);
        $limiter->method('status')->willThrowException(DatabaseException::queryFailed(
            'SELECT attempts, expires_at FROM framework_rate_limit WHERE key_hash = ? LIMIT 1',
            'MySQL server has gone away.',
            new \RuntimeException('MySQL server has gone away.', 2006),
        ));
        $throttler = $this->throttler($limiter);

        $this->expectException(DatabaseException::class);
        $throttler->loginStatus(new ServerRequest('POST', '/admin/login'), 'root@example.test');
    }

    /**
     * Verifies that a schema validation failure remains a runtime error
     */
    public function testTableAvailabilityFailureIsNotBypassed(): void
    {
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('tableExists')->willThrowException(DatabaseException::queryFailed(
            'SELECT 1 FROM information_schema.tables',
            'MySQL server has gone away.',
            new \RuntimeException('MySQL server has gone away.', 2006),
        ));

        $this->expectException(DatabaseException::class);

        new AuthenticationThrottler(
            limiter: self::createStub(RateLimiterInterface::class),
            configuration: $this->configuration(),
            requests: new HttpRequestInspector(),
            database: new Database(self::createStub(ConnectionInterface::class), $driver),
        );
    }

    /**
     * Creates a throttler with the same default configuration as the host application
     */
    private function throttler(RateLimiterInterface $limiter, bool $tableExists = true): AuthenticationThrottler
    {
        return new AuthenticationThrottler(
            limiter: $limiter,
            configuration: $this->configuration(),
            requests: new HttpRequestInspector(),
            database: $this->database($tableExists),
        );
    }

    /**
     * Creates a database adapter with a pre-defined table availability limiter
     */
    private function database(bool $tableExists): Database
    {
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('tableExists')->willReturn($tableExists);

        return new Database(
            self::createStub(ConnectionInterface::class),
            $driver,
        );
    }

    /**
     * Creates the canonical Admin policy for the limiter test
     */
    private function configuration(): AdminAuthenticationThrottleConfiguration
    {
        return AdminAuthenticationThrottleConfiguration::defaults();
    }
}
