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

namespace Lemonade\Admin\Localization;

use Lemonade\Cms\Routing\Locale\PublicLocaleSnapshot;
use Lemonade\Framework\Cache\CacheManager;
use Lemonade\Framework\Database\Database;

/**
 * Registers the languages available in the application
 */
final readonly class LanguageRegistry
{
    private const string PUBLIC_LOCALE_SNAPSHOT_CACHE_KEY = 'admin.public-locale-snapshot.v2';

    /**
     * Configures language persistence and shared persistent cache for snapshot public snapshots
     */
    public function __construct(
        private Database $database,
        private CacheManager $cache,
    ) {}

    /**
     * Returns the atomic cached state of languages for the public CMS runtime
     */
    public function publicLocaleSnapshot(): PublicLocaleSnapshot
    {
        return PublicLocaleSnapshot::fromRows($this->publicLocaleRows());
    }

    /**
     * Returns enabled public language codes in the configured switcher order
     *
     * @return list<string>
     */
    public function enabledLocaleCodes(): array
    {
        $codes = [];
        foreach ($this->publicLocaleRows() as $row) {
            if ((bool) $row['enabled']) {
                $codes[] = $row['code'];
            }
        }

        return $codes;
    }

    /**
     * @return list<array{code:string,enabled:int,is_default:int}>
     */
    private function publicLocaleRows(): array
    {
        /** @var list<array{code:string,enabled:int,is_default:int}> $rows */
        $rows = $this->cache->rememberForever(
            self::PUBLIC_LOCALE_SNAPSHOT_CACHE_KEY,
            fn(): array => $this->database->select(
                'SELECT code, enabled, is_default FROM system_language ORDER BY sort_order, code',
            ),
        );

        return $rows;
    }

    /**
     * Removes the persistent public snapshot after successful language mutations
     */
    public function forgetPublicLocaleSnapshot(): void
    {
        $this->cache->forget(self::PUBLIC_LOCALE_SNAPSHOT_CACHE_KEY);
    }

    public function defaultLocale(): string
    {
        $rows = $this->database->select('SELECT code FROM system_language WHERE enabled=1 AND is_default=1');
        return (string) ($rows[0]['code'] ?? 'cs');
    }

    public function isEnabledNonDefault(string $locale): bool
    {
        return $this->database->select('SELECT code FROM system_language WHERE code=? AND enabled=1 AND is_default=0', [$locale]) !== [];
    }

    public function isKnownLocale(string $locale): bool
    {
        return $this->database->select('SELECT code FROM system_language WHERE code=?', [$locale]) !== [];
    }

    /** @return list<array{code:string,name:string,is_default:int}> */
    public function enabledLocales(): array
    {
        /** @var list<array{code:string,name:string,is_default:int}> $locales */
        $locales = $this->database->select(
            'SELECT code,name,is_default FROM system_language WHERE enabled=1 ORDER BY sort_order,code',
        );

        return $locales;
    }
}
