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

namespace Lemonade\Admin\Presentation;

/**
 * Records module-level file usage declarations before the finalization of the Admin bootstrap
 */
final class AdminFileUsageRegistry
{
    private const string ThumbnailUsage = 'thumbnail';
    private const string GalleryUsage = 'gallery';
    private const string AttachmentUsage = 'attachment';
    private const string RichTextImagesUsage = 'content_image';
    private const string RichTextFilesUsage = 'content_file';

    /** @var array<string,AdminFileUsageDefinition> */
    private array $definitions = [];

    /**
     * Adds a unique usage declaration
     */
    public function register(AdminFileUsageDefinition $definition): void
    {
        $key = $definition->moduleCode() . ':' . $definition->usage();
        if (isset($this->definitions[$key])) {
            throw new \LogicException(sprintf('File usage "%s" is already registered.', $key));
        }

        $this->definitions[$key] = $definition;
    }

    /**
     * Expands a modular capability into internal usage contracts
     */
    public function registerCapabilities(string $moduleCode, AdminFileCapabilities $capabilities): void
    {
        if ($capabilities->thumbnail !== null) {
            $this->register(new AdminFileUsageDefinition(
                moduleCode: $moduleCode,
                usage: self::ThumbnailUsage,
                kind: 'image',
                profile: 'admin-image',
                multiple: false,
                sortable: false,
                presentation: $capabilities->thumbnail,
            ));
        }
        if ($capabilities->gallery) {
            $this->register(new AdminFileUsageDefinition(
                moduleCode: $moduleCode,
                usage: self::GalleryUsage,
                kind: 'image',
                profile: 'admin-image',
                multiple: true,
                sortable: true,
            ));
        }
        if ($capabilities->attachments) {
            $this->register(new AdminFileUsageDefinition(
                moduleCode: $moduleCode,
                usage: self::AttachmentUsage,
                kind: 'file',
                profile: 'admin-file',
                multiple: true,
                sortable: true,
                imageProfile: 'admin-image',
            ));
        }
        if ($capabilities->richTextImages) {
            $this->register(new AdminFileUsageDefinition(
                moduleCode: $moduleCode,
                usage: self::RichTextImagesUsage,
                kind: 'image',
                profile: 'admin-image',
                multiple: true,
                sortable: false,
            ));
        }
        if ($capabilities->richTextFiles) {
            $this->register(new AdminFileUsageDefinition(
                moduleCode: $moduleCode,
                usage: self::RichTextFilesUsage,
                kind: 'file',
                profile: 'admin-file',
                multiple: true,
                sortable: false,
                imageProfile: 'admin-image',
            ));
        }
    }

    /**
     * Returns the internal usage of a rich-text image as declared by the module
     */
    public function richTextImage(string $moduleCode): AdminFileUsageDefinition
    {
        return $this->require($moduleCode, self::RichTextImagesUsage);
    }

    /**
     * Returns the internal usage of a rich-text file as declared by the module
     */
    public function richTextFile(string $moduleCode): AdminFileUsageDefinition
    {
        return $this->require($moduleCode, self::RichTextFilesUsage);
    }

    /**
     * Returns the usage declaration or rejects an unknown transport target
     */
    public function require(string $moduleCode, string $usage): AdminFileUsageDefinition
    {
        $definition = $this->definitions[$moduleCode . ':' . $usage] ?? null;
        if ($definition === null) {
            throw new \OutOfBoundsException('File usage is not registered.');
        }

        return $definition;
    }
}
