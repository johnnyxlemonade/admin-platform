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

namespace Lemonade\Admin\Tests\Unit\Presentation;

use Lemonade\Admin\Presentation\AdminFileCapabilities;
use Lemonade\Admin\Presentation\AdminFilePresentation;
use Lemonade\Admin\Presentation\AdminFileUsageDefinition;
use Lemonade\Admin\Presentation\AdminFileUsageRegistry;
use Lemonade\Framework\Upload\Config\ImageUploadProfileConfig;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the explicit image profile for polymorphic generic file usage
 */
final class AdminFileUsageDefinitionTest extends TestCase
{
    /**
     * Verifies that a generic usage definition can declare a separate image profile
     */
    public function testGenericUsageExposesOptionalImageProfile(): void
    {
        $definition = new AdminFileUsageDefinition(
            moduleCode: 'cms.news',
            usage: 'attachment',
            kind: 'file',
            profile: 'admin-file',
            multiple: true,
            sortable: true,
            imageProfile: 'admin-image',
        );

        self::assertSame('admin-image', $definition->imageProfile());
    }

    /**
     * Verifies that a clean image usage definition does not accept a polymorphic image profile
     */
    public function testImageUsageRejectsPolymorphicImageProfile(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AdminFileUsageDefinition(
            moduleCode: 'cms.news',
            usage: 'gallery',
            kind: 'image',
            profile: 'admin-image',
            multiple: true,
            sortable: true,
            imageProfile: 'admin-image',
        );
    }

    /**
     * Verifies that rich-text files preserve the polymorphic attachment contract
     */
    public function testRichTextFilesUseThePolymorphicGenericFileContract(): void
    {
        $registry = new AdminFileUsageRegistry();
        $registry->registerCapabilities('cms.news', new AdminFileCapabilities(richTextFiles: true));

        $definition = $registry->richTextFile('cms.news');

        self::assertSame('content_file', $definition->usage());
        self::assertSame('file', $definition->kind());
        self::assertSame('admin-image', $definition->imageProfile());
    }

    /**
     * Verifies that the image attachment selects the image pipeline before the chunk session
     */
    public function testFileUsageSelectsImagePipelineForAllowedImageExtension(): void
    {
        self::assertSame(
            ['kind' => 'image', 'profile' => 'admin-image'],
            $this->attachmentDefinition()->uploadPipeline('gallery.PnG', $this->imageProfile()),
        );
    }

    /**
     * Verifies that the document attachment remains within the generic file pipeline
     */
    public function testFileUsageKeepsGenericPipelineForDocumentExtension(): void
    {
        self::assertSame(
            ['kind' => 'file', 'profile' => 'admin-file'],
            $this->attachmentDefinition()->uploadPipeline('document.docx', $this->imageProfile()),
        );
    }

    /**
     * Verifies the stability of thumbnail profiles, galleries, and both rich-text uploads
     */
    public function testCmsCapabilitiesSelectTheirConfiguredPipelineBeforeChunkStart(): void
    {
        $registry = new AdminFileUsageRegistry();
        $registry->registerCapabilities('cms.news', new AdminFileCapabilities(
            thumbnail: AdminFilePresentation::Landscape,
            gallery: true,
            attachments: true,
            richTextImages: true,
            richTextFiles: true,
        ));

        self::assertSame(
            ['kind' => 'image', 'profile' => 'admin-image'],
            $registry->require('cms.news', 'thumbnail')->uploadPipeline('thumbnail.webp', null),
        );
        self::assertSame(
            ['kind' => 'image', 'profile' => 'admin-image'],
            $registry->require('cms.news', 'gallery')->uploadPipeline('gallery.jpg', null),
        );
        self::assertSame(
            ['kind' => 'image', 'profile' => 'admin-image'],
            $registry->richTextImage('cms.news')->uploadPipeline('content.png', null),
        );
        self::assertSame(
            ['kind' => 'image', 'profile' => 'admin-image'],
            $registry->richTextFile('cms.news')->uploadPipeline('inline.jpeg', $this->imageProfile()),
        );
        self::assertSame(
            ['kind' => 'file', 'profile' => 'admin-file'],
            $registry->richTextFile('cms.news')->uploadPipeline('attachment.pdf', $this->imageProfile()),
        );
    }

    /**
     * Creates a polymorphic attachment usage that is used by CMS modules
     */
    private function attachmentDefinition(): AdminFileUsageDefinition
    {
        return new AdminFileUsageDefinition(
            moduleCode: 'cms.news',
            usage: 'attachment',
            kind: 'file',
            profile: 'admin-file',
            multiple: true,
            sortable: true,
            imageProfile: 'admin-image',
        );
    }

    /**
     * Builds the current admin image profile for use before a chunk upload session starts
     */
    private function imageProfile(): ImageUploadProfileConfig
    {
        return new ImageUploadProfileConfig(
            targetDirectory: 'admin/images',
            maxBytes: 5_242_880,
            allowedExtensions: ['jpg', 'jpeg', 'png', 'webp'],
            reencode: true,
            minWidth: null,
            maxWidth: null,
            minHeight: null,
            maxHeight: null,
        );
    }
}
