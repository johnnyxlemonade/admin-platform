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

namespace Lemonade\Admin\Tests\Unit\Editor\AdminEditor;

use Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorInputFieldDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\UrlSegmentField;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldGroupBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\SeoSection;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the SEO fields and the separate URL action
 */
final class SeoSectionTest extends TestCase
{
    /**
     * Provides fully user-friendly SEO section texts in both languages
     */
    public function testSeoTranslationsExistInBothAdminLocales(): void
    {
        foreach (['cs', 'en'] as $locale) {
            $catalog = require __DIR__ . '/../../../../src/Resources/lang/' . $locale . '/admin.php';
            foreach (['tab', 'section', 'section_help', 'page_title', 'page_title_help', 'meta_description', 'meta_description_help', 'keywords', 'keywords_help'] as $key) {
                self::assertNotSame('', $catalog['seo'][$key]);
            }
        }
    }

    /**
     * Shares labels and preserves the module prefix of the canonical path
     */
    public function testSharedFieldsKeepCanonicalUrlActionAndPrefix(): void
    {
        $tab = SeoSection::tab('/office/', false);
        self::assertSame('admin.seo.tab', $tab->labelKey());

        $section = $tab->blocks()[0];
        self::assertInstanceOf(SectionBlock::class, $section);
        self::assertSame('admin.seo.section', $section->titleKey());
        self::assertSame('admin.seo.section_help', $section->descriptionKey());

        $group = $section->blocks()[0];
        self::assertInstanceOf(FieldGroupBlock::class, $group);
        $title = $group->columns()[0]->field();
        $description = $group->columns()[1]->field();
        $keywords = $group->columns()[2]->field();
        self::assertInstanceOf(AdminEditorFieldDefinition::class, $title);
        self::assertInstanceOf(AdminEditorFieldDefinition::class, $description);
        self::assertInstanceOf(AdminEditorInputFieldDefinition::class, $keywords);
        self::assertSame('admin.seo.page_title', $title->labelTranslationKey());
        self::assertSame('admin.seo.page_title_help', $title->helpTranslationKey());
        self::assertSame('admin.seo.meta_description', $description->labelTranslationKey());
        self::assertSame('admin.seo.meta_description_help', $description->helpTranslationKey());
        self::assertSame('admin.seo.keywords', $keywords->labelTranslationKey());
        self::assertSame('admin.seo.keywords_help', $keywords->helpTranslationKey());
        self::assertSame(['maxlength' => '180'], $keywords->inputAttributes());

        $url = $group->columns()[3]->field();
        self::assertInstanceOf(UrlSegmentField::class, $url);
        self::assertSame('/office/', $url->pathPrefix());
        self::assertSame('change-url', $url->actionKey());
        self::assertFalse($url->autoGenerates());
    }
}
