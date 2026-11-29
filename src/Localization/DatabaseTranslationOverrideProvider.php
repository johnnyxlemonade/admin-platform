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

use Lemonade\Framework\Localization\TranslationOverrideProviderInterface;

/**
 * Makes persisted overrides available to the framework's translation runtime
 */
final class DatabaseTranslationOverrideProvider implements TranslationOverrideProviderInterface
{
    /** @var array<string, array<string, string>> */
    private array $groups = [];

    /**
     * Configures model overrides and their persistent cache groups
     */
    public function __construct(
        private readonly TranslationOverrideModel $overrides,
        private readonly TranslationOverrideCache $cache,
    ) {
        $this->cache->registerRequestForgetter($this->forget(...));
    }

    /**
     * Returns groups with explicit overrides for the selected locale
     *
     * @return list<string>
     */
    public function groups(string $locale): array
    {
        return $this->overrides->groups($locale);
    }

    /**
     * Returns explicit overrides for a specific group from both L1 and L2 caches
     *
     * @return array<string, string>
     */
    public function group(string $locale, string $group): array
    {
        $key = $locale . "\0" . $group;

        return $this->groups[$key] ??= $this->cache->group(
            $locale,
            $group,
            fn(): array => $this->overrides->group($locale, $group),
        );
    }

    /**
     * Removes the request-local value of the modified override group
     */
    public function forget(string $locale, string $group): void
    {
        unset($this->groups[$locale . "\0" . $group]);
    }
}
