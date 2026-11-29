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

use Lemonade\Admin\Audit\AuditLogWriterInterface;
use Lemonade\Admin\Auth\AdminAuthServiceProvider;
use Lemonade\Admin\Auth\AuthenticationService;
use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Auth\LocalAuthenticationProvider;
use Lemonade\Admin\Authorization\AuthorizationResolverInterface;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CoreAuthorizationServiceProvider;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ScopeKind;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Security\Csrf\CsrfTokenManager;
use Lemonade\Framework\Session\Contract\SessionInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Verifies the canonical identity of the request from the authentication and authorization services
 */
final class RequestIdentityScopeTest extends TestCase
{
    /**
     * Verifies the shared identity within a request and isolates two requests
     */
    public function testIdentityAndAuthorizationAreCanonicalOnlyInsideOneRequest(): void
    {
        $container = new Container();
        (new AdminAuthServiceProvider())->register($container);
        (new CoreAuthorizationServiceProvider())->register($container);
        $container->instance(LocalAuthenticationProvider::class, $this->withoutConstructor(LocalAuthenticationProvider::class));
        $container->instance(Database::class, $this->withoutConstructor(Database::class));
        $container->instance(CsrfTokenManager::class, $this->withoutConstructor(CsrfTokenManager::class));
        $container->instance(AuditLogWriterInterface::class, self::createStub(AuditLogWriterInterface::class));
        $container->scoped(SessionInterface::class, RequestIdentitySessionStub::class);
        $container->freeze();

        $firstScope = $container->beginScope(ScopeKind::Request);
        $secondScope = $container->beginScope(ScopeKind::Request);

        self::assertSame($firstScope->get(AuthenticationService::class), $firstScope->get(AuthenticationService::class));
        self::assertSame($firstScope->get(CurrentUserProvider::class), $firstScope->get(CurrentPrincipalProviderInterface::class));
        self::assertSame($firstScope->get(AuthorizationService::class), $firstScope->get(AuthorizationResolverInterface::class));
        self::assertNotSame($firstScope->get(CurrentUserProvider::class), $secondScope->get(CurrentUserProvider::class));
        self::assertNotSame($firstScope->get(AuthorizationService::class), $secondScope->get(AuthorizationService::class));

        $firstScope->close();
        $secondScope->close();
    }

    /**
     * Creates an object independent of the constructor, for identity testing
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function withoutConstructor(string $class): object
    {
        return (new ReflectionClass($class))->newInstanceWithoutConstructor();
    }
}

/**
 * Provides a session storage for requests related to identity testing
 */
final class RequestIdentitySessionStub implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $values = [];

    public function start(): void {}

    public function started(): bool
    {
        return true;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->values[$key]);
    }

    public function clear(): void
    {
        $this->values = [];
    }

    public function destroy(): void
    {
        $this->clear();
    }

    public function regenerate(bool $deleteOldSession = true): void {}
}
