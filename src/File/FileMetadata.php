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

namespace Lemonade\Admin\File;

/**
 * Provides typed metadata for a file from a shared directory
 */
final readonly class FileMetadata
{
    /**
     * Sets the file's identity, storage, and presentation metadata
     */
    public function __construct(
        private int $id,
        private string $moduleCode,
        private int $entityId,
        private string $usage,
        private string $kind,
        private string $mediaCategory,
        private ?string $assetId,
        private ?string $sourceVersion,
        private ?string $storagePath,
        private string $originalFilename,
        private ?string $displayName,
        private ?string $caption,
        private string $extension,
        private string $mimeType,
        private int $fileSize,
        private ?int $width,
        private ?int $height,
        private int $sortOrder,
        private ?string $createdAt,
        private ?string $updatedAt,
    ) {}

    /**
     * Returns the stable file identifier
     */
    public function id(): int
    {
        return $this->id;
    }

    /**
     * Returns the code of the owning module
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the entity owner's identifier
     */
    public function entityId(): int
    {
        return $this->entityId;
    }

    /**
     * Returns the file usage method for the owner
     */
    public function usage(): string
    {
        return $this->usage;
    }

    /**
     * Returns the saved file type
     */
    public function kind(): string
    {
        return $this->kind;
    }

    /**
     * Returns the media category derived from the MIME type
     */
    public function mediaCategory(): string
    {
        return $this->mediaCategory;
    }

    /**
     * Returns the asset ID
     */
    public function assetId(): ?string
    {
        return $this->assetId;
    }

    /**
     * Returns an immutable copy of the image source
     */
    public function sourceVersion(): ?string
    {
        return $this->sourceVersion;
    }

    /**
     * Returns the authoritative original path relative to the private upload root
     */
    public function storagePath(): ?string
    {
        return $this->storagePath;
    }

    /**
     * Returns the original filename
     */
    public function originalFilename(): string
    {
        return $this->originalFilename;
    }

    /**
     * Returns an optional presentation name
     */
    public function displayName(): ?string
    {
        return $this->displayName;
    }

    /**
     * Returns an optional file caption
     */
    public function caption(): ?string
    {
        return $this->caption;
    }

    /**
     * Returns the file extension
     */
    public function extension(): string
    {
        return $this->extension;
    }

    /**
     * Returns the verified MIME type of the file
     */
    public function mimeType(): string
    {
        return $this->mimeType;
    }

    /**
     * Returns the file size in bytes
     */
    public function fileSize(): int
    {
        return $this->fileSize;
    }

    /**
     * Returns the image width in pixels
     */
    public function width(): ?int
    {
        return $this->width;
    }

    /**
     * Returns the image height in pixels
     */
    public function height(): ?int
    {
        return $this->height;
    }

    /**
     * Returns the file's sort order within the usage
     */
    public function sortOrder(): int
    {
        return $this->sortOrder;
    }

    /**
     * Returns the creation timestamp of database records
     */
    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * Returns the timestamp of the last database record update
     */
    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    /**
     * Returns a legacy array to maintain compatibility with the AdminFileModel contract
     *
     * @return array{
     *     id:int,
     *     module_code:string,
     *     entity_id:int,
     *     usage:string,
     *     kind:string,
     *     media_category:string,
     *     asset_id:string|null,
     *     source_version:string|null,
     *     storage_path:string|null,
     *     original_filename:string,
     *     display_name:string|null,
     *     caption:string|null,
     *     extension:string,
     *     mime_type:string,
     *     file_size:int,
     *     width:int|null,
     *     height:int|null,
     *     sort_order:int,
     *     created_at:string|null,
     *     updated_at:string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'module_code' => $this->moduleCode,
            'entity_id' => $this->entityId,
            'usage' => $this->usage,
            'kind' => $this->kind,
            'media_category' => $this->mediaCategory,
            'asset_id' => $this->assetId,
            'source_version' => $this->sourceVersion,
            'storage_path' => $this->storagePath,
            'original_filename' => $this->originalFilename,
            'display_name' => $this->displayName,
            'caption' => $this->caption,
            'extension' => $this->extension,
            'mime_type' => $this->mimeType,
            'file_size' => $this->fileSize,
            'width' => $this->width,
            'height' => $this->height,
            'sort_order' => $this->sortOrder,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
