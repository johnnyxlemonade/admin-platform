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

use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Routing\UrlGenerator;
use Lemonade\Framework\Upload\Config\UploadConfig;
use Lemonade\Image\ImageUrlGenerator;

/**
 * Creates a shared editor presentation upload based on the module's image identity
 */
final readonly class AdminFileUploadComponent
{
    /**
     * Configures source lookup, thumbnail presentation, and a named route generator
     */
    public function __construct(
        private AdminFileModel $files,
        private AdminThumbnailComponent $thumbnails,
        private ImageUrlGenerator $images,
        private UrlGenerator $urls,
        private AdminFileUsageRegistry $usages,
        private UploadConfig $uploadConfig,
    ) {}

    /**
     * Creates a collection contract over a registered shared usage without module transport
     */
    public function collection(
        string $module,
        int $entityId,
        string $usage,
        string $labelKey,
        string $helpKey,
        bool $editable = true,
        ?string $fallback = null,
        string $alt = '',
    ): AdminFileUploadCollection {
        $definition = $this->usages->require($module, $usage);
        $placeholder = '__upload_id__';

        return new AdminFileUploadCollection(
            moduleCode: $module,
            entityId: $entityId,
            usage: $usage,
            files: $this->collectionState($module, $entityId, $usage),
            startUrl: $this->urls->route('admin.file.chunk.start', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            appendUrlTemplate: $this->urls->route('admin.file.chunk.append', ['uploadId' => $placeholder]),
            completeUrlTemplate: $this->urls->route('admin.file.chunk.complete', ['uploadId' => $placeholder]),
            abortUrlTemplate: $this->urls->route('admin.file.chunk.abort', ['uploadId' => $placeholder]),
            removeUrlTemplate: $this->urls->route('admin.file.collection.remove', ['module' => $module, 'usage' => $usage, 'entity' => $entityId, 'file' => $placeholder]),
            reorderUrl: $this->urls->route('admin.file.collection.reorder', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            renameModalUrlTemplate: $this->urls->route('admin.file.collection.rename.modal', ['module' => $module, 'usage' => $usage, 'entity' => $entityId, 'file' => $placeholder]),
            labelKey: $labelKey,
            helpKey: $helpKey,
            kind: $definition->kind(),
            multiple: $definition->multiple(),
            sortable: $definition->sortable(),
            editable: $editable,
            profile: $this->profile($definition),
            presentation: $definition->presentation(),
            fallback: $fallback,
            alt: $alt,
        );
    }

    /**
     * Creates an explicit image target for shared rich-text upload components
     */
    public function richTextImageTarget(string $module, int $entityId): AdminRichTextImageUploadTarget
    {
        $definition = $this->usages->richTextImage($module);
        $usage = $definition->usage();
        if ($definition->kind() !== 'image' || !$definition->multiple()) {
            throw new \LogicException('Rich-text image usage must accept multiple images.');
        }

        $placeholder = '__upload_id__';

        return new AdminRichTextImageUploadTarget(
            moduleCode: $module,
            entityId: $entityId,
            usage: $usage,
            collectionUrl: $this->urls->route('admin.file.collection.index', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            removeUrlTemplate: $this->urls->route('admin.file.collection.remove', ['module' => $module, 'usage' => $usage, 'entity' => $entityId, 'file' => $placeholder]),
            startUrl: $this->urls->route('admin.file.chunk.start', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            appendUrlTemplate: $this->urls->route('admin.file.chunk.append', ['uploadId' => $placeholder]),
            completeUrlTemplate: $this->urls->route('admin.file.chunk.complete', ['uploadId' => $placeholder]),
            abortUrlTemplate: $this->urls->route('admin.file.chunk.abort', ['uploadId' => $placeholder]),
            profile: $this->profile($definition),
        );
    }

    /**
     * Creates an explicit file target for shared rich-text upload components
     */
    public function richTextFileTarget(string $module, int $entityId): AdminRichTextFileUploadTarget
    {
        $definition = $this->usages->richTextFile($module);
        $usage = $definition->usage();
        if ($definition->kind() !== 'file' || !$definition->multiple()) {
            throw new \LogicException('Rich-text file usage must accept multiple files.');
        }

        $placeholder = '__upload_id__';

        return new AdminRichTextFileUploadTarget(
            moduleCode: $module,
            entityId: $entityId,
            usage: $usage,
            collectionUrl: $this->urls->route('admin.file.collection.index', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            removeUrlTemplate: $this->urls->route('admin.file.collection.remove', ['module' => $module, 'usage' => $usage, 'entity' => $entityId, 'file' => $placeholder]),
            startUrl: $this->urls->route('admin.file.chunk.start', ['module' => $module, 'usage' => $usage, 'entity' => $entityId]),
            appendUrlTemplate: $this->urls->route('admin.file.chunk.append', ['uploadId' => $placeholder]),
            completeUrlTemplate: $this->urls->route('admin.file.chunk.complete', ['uploadId' => $placeholder]),
            abortUrlTemplate: $this->urls->route('admin.file.chunk.abort', ['uploadId' => $placeholder]),
            publicDownloadUrlTemplate: $this->urls->route('api.file.download', ['fileId' => $placeholder]),
            profile: $this->profile($definition),
        );
    }

    /**
     * Returns the current shared collection after individual AJAX mutations
     *
     * @return list<array<string,mixed>>
     */
    public function collectionState(string $module, int $entityId, string $usage): array
    {
        $files = $this->files->listForEntity($module, $entityId, $usage);
        foreach ($files as &$file) {
            $file['metadata'] = $this->fileMetadata($file);

            if ($file['kind'] === 'image' && is_string($file['source_version'] ?? null)) {
                $definition = $this->usages->require($module, $usage);
                $presentation = $definition->presentation() === AdminFilePresentation::Landscape ? 'preview' : 'thumbnail';
                $url = $this->thumbnails->image((int) $file['id'], presentation: $presentation)->url();
                $file['preview_url'] = $url === null ? null : $this->versionedUrl($url, $file['source_version']);
                $file['original_url'] = $this->versionedUrl(
                    $this->images->originalUrl((int) $file['id']),
                    $file['source_version'],
                );
            }
        }
        unset($file);

        return $files;
    }

    /**
     * Adds an immutable source version to the canonical image URL for immediate replacement loading
     */
    private function versionedUrl(string $url, string $sourceVersion): string
    {
        return $url . (str_contains($url, '?') ? '&' : '?') . 'v=' . rawurlencode($sourceVersion);
    }

    /**
     * Transforms the authoritative framework profile into metadata for shared Admin upload
     */
    public function profile(AdminFileUsageDefinition $definition): AdminFileUploadProfilePresentation
    {
        $profile = $definition->kind() === 'image'
            ? $this->uploadConfig->images[$definition->profile()] ?? null
            : $this->uploadConfig->files[$definition->profile()] ?? null;
        if ($profile === null) {
            throw new \OutOfBoundsException('Upload profile is not configured.');
        }

        return new AdminFileUploadProfilePresentation(
            accept: implode(',', array_map(static fn(string $extension): string => '.' . $extension, $profile->allowedExtensions())),
            allowedExtensions: array_map(strtoupper(...), $profile->allowedExtensions()),
            maxBytes: $profile->maxBytes(),
            maxSizeLabel: human_filesize($profile->maxBytes(), 1),
        );
    }

    /**
     * Assembles metadata for a shared file collection view that has already been uploaded
     *
     * @param array<string,mixed> $file
     */
    private function fileMetadata(array $file): string
    {
        $metadata = [strtoupper((string) $file['extension'])];
        $width = filter_var($file['width'] ?? null, FILTER_VALIDATE_INT);
        $height = filter_var($file['height'] ?? null, FILTER_VALIDATE_INT);

        if ($file['kind'] === 'image' && is_int($width) && $width > 0 && is_int($height) && $height > 0) {
            $metadata[] = sprintf('%d × %d px', $width, $height);
        }

        $metadata[] = human_filesize((int) $file['file_size'], 1);

        return implode(' · ', $metadata);
    }
}
