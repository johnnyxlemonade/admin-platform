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

namespace Lemonade\Admin\Tests\Unit\System\Languages;

use Lemonade\Admin\Auth\AdminPrincipalInterface;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Auth\LocalAdminPrincipal;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\System\Languages\Models\LanguageModel;
use Lemonade\Admin\System\Languages\Services\LanguageService;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\DatabaseResultInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LanguageServiceTest extends TestCase
{
    /**
     * Verifies that saving an unchanged language does not create a new record or audit transaction
     */
    public function testIdenticalUpdateDoesNotWriteOrAudit(): void
    {
        $queries = [];
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->method('query')->willReturnCallback(function (string $sql, array|false $bindings) use (&$queries): DatabaseResultInterface {
            $queries[] = [
                'sql' => $sql,
                'bindings' => $bindings === false ? [] : array_values($bindings),
            ];

            return $this->databaseResult([[
                'id' => 4,
                'code' => 'cs',
                'name' => 'Čeština',
                'enabled' => 1,
                'is_default' => 1,
                'sort_order' => 10,
            ]]);
        });
        $service = new LanguageService(
            new LanguageModel($driver),
            (new \ReflectionClass(TransactionalEventProcessor::class))->newInstanceWithoutConstructor(),
            $this->localActorGuard(),
        );

        $service->update(4, 'Čeština', 10);

        self::assertCount(1, $queries);
        self::assertStringContainsString('SELECT', $queries[0]['sql']);
        self::assertStringNotContainsString('UPDATE', $queries[0]['sql']);
    }

    /**
     * Verifies that the create method rejects a time-insensitive variant of an existing language code
     */
    public function testCreateRejectsAnUppercaseVariantOfAnExistingLanguageCode(): void
    {
        $queries = [];
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->method('query')->willReturnCallback(function (string $sql, array|false $bindings) use (&$queries): DatabaseResultInterface {
            $queries[] = [
                'sql' => $sql,
                'bindings' => $bindings === false ? [] : array_values($bindings),
            ];

            return $this->databaseResult([['__exists' => 1]]);
        });
        $service = new LanguageService(
            new LanguageModel($driver),
            (new \ReflectionClass(TransactionalEventProcessor::class))->newInstanceWithoutConstructor(),
            $this->localActorGuard(),
        );

        try {
            $service->create('CS', 'Czech', false, 0);
            self::fail('An existing code must be rejected before persistence.');
        } catch (RuntimeException $exception) {
            self::assertSame('languages.validation.code_taken', $exception->getMessage());
        }

        self::assertCount(1, $queries);
        self::assertStringContainsString('LOWER(code) = ?', $queries[0]['sql']);
        self::assertSame(['cs'], $queries[0]['bindings']);
    }

    /**
     * Creates the result of a database query with the provided rows
     *
     * @param list<array<string, mixed>> $rows
     */
    private function databaseResult(array $rows): DatabaseResultInterface
    {
        $result = self::createStub(DatabaseResultInterface::class);
        $result->method('result_array')->willReturn($rows);

        return $result;
    }

    /**
     * Creates a guard for auditing a local user's mutation
     */
    private function localActorGuard(): LocalActorGuard
    {
        $user = new AuthenticatedUser(7, 'admin@example.test');

        return new LocalActorGuard(new class ($user) implements CurrentPrincipalProviderInterface {
            /**
             * Sets the local user for the test environment
             */
            public function __construct(private AuthenticatedUser $user) {}

            /**
             * Returns the local principal corresponding to the test user
             */
            public function currentPrincipal(): AdminPrincipalInterface
            {
                return new LocalAdminPrincipal($this->user);
            }

            /**
             * Returns the currently logged-in local user
             */
            public function currentUser(): AuthenticatedUser
            {
                return $this->user;
            }
        });
    }
}
