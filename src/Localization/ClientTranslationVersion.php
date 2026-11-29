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

use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Localization\Config\LocalizationConfig;
use Lemonade\Framework\Localization\FileTranslator;
use Lemonade\Framework\Localization\TranslationResourceRegistry;
use ReflectionClass;

/**
 * Determines the client translation version from its source file
 */
final class ClientTranslationVersion
{
    /** @var array<string, int> */
    private array $revisions = [];

    /**
     * Configures application paths, localization, and registered translation sources
     */
    public function __construct(
        private readonly ApplicationContext $context,
        private readonly LocalizationConfig $config,
        private readonly TranslationResourceRegistry $resources,
        private readonly TranslationOverrideModel $overrides,
        private readonly TranslationOverrideCache $cache,
    ) {
        $this->cache->registerRequestForgetter($this->forget(...));
    }

    /**
     * Returns the versions for the administration group for both languages
     *
     * @return array<string, string>
     */
    public function versions(string $group): array
    {
        $versions = [];
        foreach (AdminUiLocale::SUPPORTED_LOCALES as $locale) {
            $versions[$locale] = $this->version($group, $locale);
        }

        return $versions;
    }

    /**
     * Calculates the source resource fingerprint for the specified language
     */
    public function version(string $group, string $locale): string
    {
        $hash = hash_init('sha256');
        hash_update($hash, "client-i18n\0{$group}\0{$locale}\0");

        foreach ($this->paths($group, $locale) as $path) {
            if (!is_file($path)) {
                continue;
            }

            hash_update($hash, $path . "\0");
            $fileHash = hash_file('sha256', $path);
            if ($fileHash === false) {
                throw new \RuntimeException(sprintf('Unable to fingerprint translation resource "%s".', $path));
            }

            hash_update($hash, $fileHash);
            hash_update($hash, "\0");
        }

        foreach ($this->locales($locale) as $candidate) {
            hash_update($hash, "override\0{$candidate}\0{$this->revision($candidate, $group)}\0");
        }

        return hash_final($hash);
    }

    /**
     * Returns files that affect the group and language fingerprint
     *
     * @return list<string>
     */
    private function paths(string $group, string $locale): array
    {
        $locales = $this->locales($locale);
        $paths = [];
        $translatorPath = (new ReflectionClass(FileTranslator::class))->getFileName();
        if ($translatorPath === false) {
            throw new \LogicException('Unable to locate the framework translator.');
        }

        foreach ($locales as $candidate) {
            $paths[] = $this->context->path('src/Language/' . $candidate . '/' . $group . '.php');
            $paths[] = dirname($translatorPath) . '/Language/' . $candidate . '/' . $group . '.php';
            foreach ($this->resources->directories() as $directory) {
                $paths[] = $directory . '/' . $candidate . '/' . $group . '.php';
            }
            $paths[] = $this->context->appPath('Language/' . $candidate . '/' . $group . '.php');
        }

        return $paths;
    }

    /**
     * Returns locale candidates in the same fallback order as the framework's translator
     *
     * @return list<string>
     */
    private function locales(string $locale): array
    {
        return $locale === $this->config->fallbackLocale
            ? [$locale]
            : [$this->config->fallbackLocale, $locale];
    }

    /**
     * Returns the previously loaded override revision for the language and group
     */
    private function revision(string $locale, string $group): int
    {
        $key = $locale . "\0" . $group;

        return $this->revisions[$key] ??= $this->cache->revision(
            $locale,
            $group,
            fn(): int => $this->overrides->revision($locale, $group),
        );
    }

    /**
     * Removes request-local revision of modified override groups
     */
    public function forget(string $locale, string $group): void
    {
        unset($this->revisions[$locale . "\0" . $group]);
    }
}
