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

namespace Lemonade\Admin\Tests\Unit\Localization;

use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Localization\LanguageRegistry;
use Lemonade\Admin\Localization\PublicLocaleSnapshotCacheInvalidator;
use Lemonade\Framework\Cache\CacheManager;
use Lemonade\Framework\Cache\Store\ArrayCacheItemPool;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the persistent language snapshot for the public CMS runtime
 */
final class LanguageRegistryPublicLocaleSnapshotTest extends TestCase
{
    /**
     * Verifies the mapping of the default, active, and disabled locale from a single snapshot
     */
    public function testMapsPublicLocaleSnapshotFromOneDatabaseRead(): void
    {
        $reads = 0;
        $registry = $this->registry($reads);

        $snapshot = $registry->publicLocaleSnapshot();

        self::assertSame('cs', $snapshot->getDefaultLocale());
        self::assertTrue($snapshot->isEnabledNonDefault('en'));
        self::assertFalse($snapshot->isEnabledNonDefault('cs'));
        self::assertTrue($snapshot->isKnownLocale('de'));
        self::assertSame(['cs', 'en'], $registry->enabledLocaleCodes());
        self::assertSame(1, $reads);
    }

    /**
     * Verifies that the warm cache does not read the system_language
     */
    public function testReusesThePersistentPublicLocaleSnapshot(): void
    {
        $reads = 0;
        $registry = $this->registry($reads);

        $registry->publicLocaleSnapshot();
        $registry->publicLocaleSnapshot();

        self::assertSame(1, $reads);
    }

    /**
     * Verifies the invalidation of snapshots for all events that modify the public locale state
     */
    public function testInvalidatesTheSnapshotForEveryLanguageMutationEvent(): void
    {
        foreach ([
            'system.languages.created',
            'system.languages.updated',
            'system.languages.enabled',
            'system.languages.disabled',
            'system.languages.default_changed',
        ] as $eventCode) {
            $reads = 0;
            $registry = $this->registry($reads);
            $invalidator = new PublicLocaleSnapshotCacheInvalidator($registry);

            $registry->publicLocaleSnapshot();
            $invalidator->handle(new DomainEvent($eventCode, 'system.languages', 'language', '1'));
            $registry->publicLocaleSnapshot();

            self::assertSame(2, $reads, $eventCode);
        }
    }

    /**
     * Creates a registry with an in-memory framework cache and a database read cache
     */
    private function registry(int &$reads): LanguageRegistry
    {
        $connection = self::createStub(ConnectionInterface::class);
        $connection->method('select')->willReturnCallback(function (string $sql) use (&$reads): array {
            ++$reads;
            self::assertSame('SELECT code, enabled, is_default FROM system_language ORDER BY sort_order, code', $sql);

            return [
                ['code' => 'cs', 'enabled' => 1, 'is_default' => 1],
                ['code' => 'en', 'enabled' => 1, 'is_default' => 0],
                ['code' => 'de', 'enabled' => 0, 'is_default' => 0],
            ];
        });

        return new LanguageRegistry(
            new Database($connection, self::createStub(DatabaseDriverInterface::class)),
            new CacheManager(new ArrayCacheItemPool()),
        );
    }
}
