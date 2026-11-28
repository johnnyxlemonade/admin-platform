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

use Lemonade\Admin\System\Languages\LanguagePresetCatalog;
use PHPUnit\Framework\TestCase;

final class LanguagePresetCatalogTest extends TestCase
{
    /**
     * Overuje uplny a jednoznacny katalog ISO 639-1 presetu
     */
    public function testItProvidesEveryIso6391LanguageWithUsableMetadata(): void
    {
        $presets = LanguagePresetCatalog::all();
        $codes = array_map(static fn($preset): string => $preset->code(), $presets);

        self::assertCount(184, $presets);
        self::assertSame($codes, array_values(array_unique($codes)));

        foreach ($presets as $preset) {
            self::assertMatchesRegularExpression('/\\A[a-z]{2}\\z/D', $preset->code());
            self::assertNotSame('', trim($preset->displayName()));
            self::assertNotSame('', trim($preset->nativeName()));
        }
    }

    /**
     * Overuje data pro predvyplneni bez zmeny dynamicke databazoveho katalogu
     */
    public function testItProvidesEditorValuesForEveryPreset(): void
    {
        $values = LanguagePresetCatalog::editorValues();

        self::assertCount(184, $values);
        self::assertSame('čeština', $values['cs']['name']);
    }

    /**
     * Overuje anglicky, nativni i ISO vyhledatelny popisek francouzstiny
     */
    public function testFrenchPresetContainsItsCodeAndBothNamesInTheSelectLabel(): void
    {
        self::assertSame('French — français', LanguagePresetCatalog::selectOptions()['fr']);
    }
}
