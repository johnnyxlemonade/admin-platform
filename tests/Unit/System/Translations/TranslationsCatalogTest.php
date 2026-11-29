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

namespace Lemonade\Admin\Tests\Unit\System\Translations;

use Lemonade\Admin\System\Translations\TranslationsCatalog;
use Lemonade\Framework\Localization\TranslationOverrideProviderInterface;
use Lemonade\Framework\Localization\TranslationSourceCatalogInterface;
use Lemonade\Framework\Localization\TranslationSourceContribution;
use Lemonade\Framework\Localization\TranslationSourceEntry;
use Lemonade\Framework\Localization\TranslationSourceProvenance;
use Lemonade\Framework\Localization\TranslatorInterface;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the projection of source and resolved translations for a group project
 */
final class TranslationsCatalogTest extends TestCase
{
    /**
     * Verifies that a group map covers all its keys
     */
    public function testItBuildsTheProjectionFromGroupMaps(): void
    {
        $sources = new TranslationsCatalogSource([
            $this->entry('messages', 'first', 'První', 'shared'),
            $this->entry('messages', 'second', 'Druhý', 'shared'),
            $this->entry('forms', 'label', 'Štítek', 'forms'),
        ]);
        $overrides = new TranslationsCatalogOverrides([
            'messages' => ['second' => 'Vlastní druhý'],
            'forms' => [],
        ]);
        $translator = new TranslationsCatalogTranslator([
            'messages' => ['first' => 'První', 'second' => 'Vlastní druhý'],
            'forms' => ['label' => 'Štítek'],
        ]);

        $entries = (new TranslationsCatalog($sources, $translator, $overrides))->entries('cs');

        self::assertSame(['messages', 'forms'], $overrides->requestedGroups);
        self::assertSame(['messages', 'forms'], $translator->requestedGroups);
        self::assertSame('První', $entries[0]['effective']);
        self::assertSame('Vlastní druhý', $entries[1]['effective']);
        self::assertTrue($entries[1]['overridden']);
        self::assertSame('forms', $entries[2]['owner']);
    }

    /**
     * Creates a source record with a declared owner
     */
    private function entry(string $group, string $key, string $value, string $owner): TranslationSourceEntry
    {
        return new TranslationSourceEntry(
            locale: 'cs',
            group: $group,
            key: $key,
            value: $value,
            contributions: [
                new TranslationSourceContribution(
                    value: $value,
                    provenance: new TranslationSourceProvenance('resource', '/translations', $owner),
                ),
            ],
        );
    }
}

/**
 * Provides a fixed source catalog for group projects
 */
final class TranslationsCatalogSource implements TranslationSourceCatalogInterface
{
    /**
     * @param list<TranslationSourceEntry> $entries
     */
    public function __construct(private readonly array $entries) {}

    public function locales(): array
    {
        return ['cs'];
    }

    public function groups(string $locale): array
    {
        return ['forms', 'messages'];
    }

    public function entries(?string $locale = null): array
    {
        return $locale === null || $locale === 'cs' ? $this->entries : [];
    }

    public function lines(string $locale, string $group): array
    {
        return [];
    }
}

/**
 * Records explicit value reads by groups
 */
final class TranslationsCatalogOverrides implements TranslationOverrideProviderInterface
{
    /**
     * @var list<string>
     */
    public array $requestedGroups = [];

    /**
     * @param array<string, array<string, string>> $values
     */
    public function __construct(private readonly array $values) {}

    public function groups(string $locale): array
    {
        return array_keys($this->values);
    }

    public function group(string $locale, string $group): array
    {
        $this->requestedGroups[] = $group;

        return $this->values[$group] ?? [];
    }
}

/**
 * Records group-level resolved values without per-key resolution
 */
final class TranslationsCatalogTranslator implements TranslatorInterface
{
    /**
     * @var list<string>
     */
    public array $requestedGroups = [];

    /**
     * @param array<string, array<string, string>> $values
     */
    public function __construct(private readonly array $values) {}

    public function setLocale(?string $locale): self
    {
        return $this;
    }

    public function locale(): ?string
    {
        return null;
    }

    public function get(string $key, array $replacements = [], ?string $locale = null): string
    {
        throw new \LogicException('Catalog projection must resolve groups instead of individual keys.');
    }

    public function group(string $group, ?string $locale = null): array
    {
        $this->requestedGroups[] = $group;

        return $this->values[$group] ?? [];
    }

    public function all(?string $locale = null): array
    {
        return $this->values;
    }
}
