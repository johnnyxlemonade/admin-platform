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

use Lemonade\Framework\Cache\CacheManager;

/**
 * Shares a persistent cache of explicit override groups and their revisions
 */
final class TranslationOverrideCache
{
    /** @var list<callable(string,string):void> */
    private array $requestForgetters = [];

    /**
     * Configures the framework cache for the localization runtime
     */
    public function __construct(private readonly CacheManager $cache) {}

    /**
     * Loads the group of overrides and stores the empty result without expiration
     *
     * @param callable():array<string,string> $load
     * @return array<string,string>
     */
    public function group(string $locale, string $group, callable $load): array
    {
        /** @var array<string,string> $overrides */
        $overrides = $this->cache->rememberForever(
            $this->groupKey($locale, $group),
            $load,
        );

        return $overrides;
    }

    /**
     * Loads revision overrides and stores them with no expiration
     *
     * @param callable():int $load
     */
    public function revision(string $locale, string $group, callable $load): int
    {
        /** @var int $revision */
        $revision = $this->cache->rememberForever(
            $this->revisionKey($locale, $group),
            $load,
        );

        return $revision;
    }

    /**
     * Removes only values affected by a single modified group
     */
    public function forget(string $locale, string $group): void
    {
        $this->cache->forget($this->groupKey($locale, $group));
        $this->cache->forget($this->revisionKey($locale, $group));

        foreach ($this->requestForgetters as $forget) {
            $forget($locale, $group);
        }
    }

    /**
     * Registers an L1 invalidation service that reads the same override identity
     *
     * @param callable(string,string):void $forget
     */
    public function registerRequestForgetter(callable $forget): void
    {
        $this->requestForgetters[] = $forget;
    }

    /**
     * Creates a secure and stable key for the override group
     */
    private function groupKey(string $locale, string $group): string
    {
        return 'admin.translation-overrides.group.' . $this->identityHash($locale, $group);
    }

    /**
     * Creates a secure and stable key for revision groups
     */
    private function revisionKey(string $locale, string $group): string
    {
        return 'admin.translation-overrides.revision.' . $this->identityHash($locale, $group);
    }

    /**
     * Removes any locale and group without unauthorized characters from the cache key
     */
    private function identityHash(string $locale, string $group): string
    {
        return hash('sha256', $locale . "\0" . $group);
    }
}
