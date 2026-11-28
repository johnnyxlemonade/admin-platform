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

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Audit\AuditActorType;
use Lemonade\Admin\Audit\AuditLogWriterInterface;
use Lemonade\Admin\Auth\Http\Controller\LoginController;
use Lemonade\Admin\Auth\Http\Controller\MfaController;
use Lemonade\Admin\Auth\Http\Controller\SessionLockController;
use Lemonade\Admin\Event\DomainEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class AuthenticationFailureAuditTest extends TestCase
{
    /**
     * @param class-string $controllerClass
     * @param array{method:string,reason:string,email?:string} $expectedPayload
     */
    #[DataProvider('failureEvents')]
    public function testFailureAuditUsesAnonymousActorAndMinimalPayload(
        string $controllerClass,
        string $eventCode,
        array $expectedPayload,
        ?string $email,
    ): void {
        $recorded = [];
        $audit = $this->createMock(AuditLogWriterInterface::class);
        $audit->expects(self::once())
            ->method('record')
            ->willReturnCallback(static function (DomainEvent $event, AuditActor $actor) use (&$recorded): void {
                $recorded = [$event, $actor];
            });

        $reflection = new ReflectionClass($controllerClass);
        $controller = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('audit')->setValue($controller, $audit);
        $arguments = [$eventCode, $expectedPayload['reason']];
        if ($controllerClass === LoginController::class) {
            $arguments[] = $email;
        }
        $reflection->getMethod('auditFailure')->invokeArgs($controller, $arguments);

        self::assertInstanceOf(DomainEvent::class, $recorded[0]);
        self::assertInstanceOf(AuditActor::class, $recorded[1]);
        self::assertSame($eventCode, $recorded[0]->code());
        self::assertSame($expectedPayload, $recorded[0]->payload());
        self::assertSame(AuditActorType::Anonymous, $recorded[1]->type());
        self::assertSame('admin-auth', $recorded[1]->key());
        self::assertNull($recorded[1]->userId());
    }

    /**
     * @return iterable<string, array{class-string, string, array{method:string,reason:string,email?:string}, string|null}>
     */
    public static function failureEvents(): iterable
    {
        yield 'local login failure' => [LoginController::class, 'system.authentication.login_failed', ['method' => 'local', 'reason' => 'invalid_credentials', 'email' => 'normalized@example.com'], ' Normalized@Example.COM '];
        yield 'local login throttle' => [LoginController::class, 'system.authentication.login_throttled', ['method' => 'local', 'reason' => 'rate_limited', 'email' => 'normalized@example.com'], ' Normalized@Example.COM '];
        yield 'MFA failure' => [MfaController::class, 'system.authentication.mfa_failed', ['method' => 'totp', 'reason' => 'invalid_code'], null];
        yield 'MFA throttle' => [MfaController::class, 'system.authentication.mfa_throttled', ['method' => 'totp', 'reason' => 'rate_limited'], null];
        yield 'session unlock failure' => [SessionLockController::class, 'system.authentication.session_unlock_failed', ['method' => 'local', 'reason' => 'invalid_credentials'], null];
        yield 'session unlock throttle' => [SessionLockController::class, 'system.authentication.session_unlock_throttled', ['method' => 'local', 'reason' => 'rate_limited'], null];
    }

    public function testLoginFailureDoesNotPersistInvalidRawIdentifier(): void
    {
        $recorded = [];
        $audit = self::createStub(AuditLogWriterInterface::class);
        $audit->method('record')->willReturnCallback(static function (DomainEvent $event) use (&$recorded): void {
            $recorded = $event->payload();
        });
        $reflection = new ReflectionClass(LoginController::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('audit')->setValue($controller, $audit);

        $reflection->getMethod('auditFailure')->invoke($controller, 'system.authentication.login_failed', 'invalid_credentials', 'attacker input');

        self::assertArrayNotHasKey('email', $recorded);
    }
}
