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

use Lemonade\Admin\Presentation\AdminFileUploadCollection;

/**
 * Composes the media tabs and the CMS editor's image preview panel
 */
final class CmsMediaSection
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates a gallery section with an empty state
     */
    public static function gallery(string $module, ?AdminFileUploadCollection $upload): AdminEditorTab
    {
        return self::tab('gallery', 'admin.file_upload.gallery', $module . '.editor.sections.gallery_help', $upload);
    }

    /**
     * Creates the attachments section, including an empty state
     */
    public static function attachments(string $module, ?AdminFileUploadCollection $upload): AdminEditorTab
    {
        return self::tab('attachments', 'admin.file_upload.attachments', $module . '.editor.sections.attachments_help', $upload);
    }

    /**
     * Creates a thumbnail viewing panel if the upload collection is available
     */
    public static function thumbnail(string $module, ?AdminFileUploadCollection $upload): ?SectionBlock
    {
        if ($upload === null) {
            return null;
        }

        return new SectionBlock(
            id: 'thumbnail',
            blocks: [new CustomViewBlock('admin::components.file-upload-collection', ['uploadCollection' => $upload])],
            title: '',
            titleKey: $module . '.editor.thumbnail.title',
            descriptionKey: $module . '.editor.sections.thumbnail_help',
        );
    }

    /**
     * Creates a tab for a media collection
     */
    private static function tab(string $id, string $labelKey, string $descriptionKey, ?AdminFileUploadCollection $upload): AdminEditorTab
    {
        return new AdminEditorTab(
            id: $id,
            label: '',
            blocks: [new SectionBlock(
                id: $id,
                blocks: $upload === null ? [] : [new CustomViewBlock('admin::components.file-upload-collection', ['uploadCollection' => $upload])],
                title: '',
                titleKey: $labelKey,
                descriptionKey: $descriptionKey,
            )],
            labelKey: $labelKey,
        );
    }
}
