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

namespace Lemonade\Admin\Editor\AdminEditor\Layout;

use Lemonade\Admin\Editor\AdminEditor\Field\Field;

/**
 * Creates a common SEO section for the content editor
 */
final class SeoSection
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates an SEO field with a separate action for changing the canonical URL
     */
    public static function tab(string $pathPrefix, bool $autoGenerateUrl): AdminEditorTab
    {
        return self::tabForCapabilities(
            pathPrefix: $pathPrefix,
            autoGenerateUrl: $autoGenerateUrl,
            seoEnabled: true,
            canonicalUrlEnabled: true,
        ) ?? throw new \LogicException('The default SEO tab must contain fields.');
    }

    /**
     * Creates the SEO tab from independently enabled metadata and canonical URL fields
     */
    public static function tabForCapabilities(
        string $pathPrefix,
        bool $autoGenerateUrl,
        bool $seoEnabled,
        bool $canonicalUrlEnabled,
    ): ?AdminEditorTab {
        $columns = [];
        if ($seoEnabled) {
            $columns = [
                new FieldColumn(
                    Field::text('page_title', labelKey: 'admin.seo.page_title')
                        ->attributes(['maxlength' => '180'])
                        ->help('', 'admin.seo.page_title_help'),
                    md: 12,
                ),
                new FieldColumn(
                    Field::textarea('meta_description', labelKey: 'admin.seo.meta_description')
                        ->attributes(['maxlength' => '255'])
                        ->help('', 'admin.seo.meta_description_help'),
                    md: 12,
                ),
                new FieldColumn(
                    Field::text('keywords', labelKey: 'admin.seo.keywords')
                        ->attributes(['maxlength' => '180'])
                        ->help('', 'admin.seo.keywords_help'),
                    md: 12,
                ),
            ];
        }
        if ($canonicalUrlEnabled) {
            $columns[] = new FieldColumn(
                Field::urlSegment('url_segment')
                    ->attributes(['maxlength' => '180'])
                    ->prefix($pathPrefix)
                    ->source(field: 'title', autoGenerate: $autoGenerateUrl)
                    ->action('change-url'),
                md: 12,
            );
        }
        if ($columns === []) {
            return null;
        }

        $labelKey = $seoEnabled ? 'admin.seo.tab' : 'admin.url_segment.tab';
        $titleKey = $seoEnabled ? 'admin.seo.section' : 'admin.url_segment.section';
        $descriptionKey = match (true) {
            $seoEnabled && $canonicalUrlEnabled => 'admin.seo.section_help',
            $seoEnabled => 'admin.seo.section_help_without_url',
            default => 'admin.url_segment.section_help',
        };

        return new AdminEditorTab(
            id: 'seo',
            label: '',
            blocks: [new SectionBlock(
                id: 'seo',
                blocks: [new FieldGroupBlock($columns)],
                title: '',
                titleKey: $titleKey,
                description: '',
                descriptionKey: $descriptionKey,
            )],
            labelKey: $labelKey,
        );
    }
}
