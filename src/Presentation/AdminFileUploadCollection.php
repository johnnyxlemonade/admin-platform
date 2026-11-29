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
 * Handles shared presentation and endpoints for a single or multiple file usage collection
 */
final readonly class AdminFileUploadCollection
{
    /**
     * @param list<array<string,mixed>> $files
     */
    public function __construct(
        private string $moduleCode,
        private int $entityId,
        private string $usage,
        private array $files,
        private string $startUrl,
        private string $appendUrlTemplate,
        private string $completeUrlTemplate,
        private string $abortUrlTemplate,
        private string $removeUrlTemplate,
        private string $reorderUrl,
        private string $renameModalUrlTemplate,
        private string $labelKey,
        private string $helpKey,
        private string $kind,
        private bool $multiple,
        private bool $sortable,
        private bool $editable,
        private AdminFileUploadProfilePresentation $profile,
        private AdminFilePresentation $presentation,
        private ?string $fallback,
        private string $alt,
    ) {}

    /** @return list<array<string,mixed>> */
    public function files(): array
    {
        return $this->files;
    }

    public function startUrl(): string
    {
        return $this->startUrl;
    }

    public function appendUrlTemplate(): string
    {
        return $this->appendUrlTemplate;
    }

    public function completeUrlTemplate(): string
    {
        return $this->completeUrlTemplate;
    }

    public function abortUrlTemplate(): string
    {
        return $this->abortUrlTemplate;
    }

    public function removeUrlTemplate(): string
    {
        return $this->removeUrlTemplate;
    }

    public function reorderUrl(): string
    {
        return $this->reorderUrl;
    }

    /**
     * Returns the URL template for a shared modal action to rename a file identity
     */
    public function renameModalUrlTemplate(): string
    {
        return $this->renameModalUrlTemplate;
    }

    public function labelKey(): string
    {
        return $this->labelKey;
    }

    public function helpKey(): string
    {
        return $this->helpKey;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function multiple(): bool
    {
        return $this->multiple;
    }

    public function sortable(): bool
    {
        return $this->sortable;
    }

    public function editable(): bool
    {
        return $this->editable;
    }

    /**
     * Returns the active framework upload profile presentation rules
     */
    public function profile(): AdminFileUploadProfilePresentation
    {
        return $this->profile;
    }

    /**
     * Determines whether the collection renders a single image presentation locally
     */
    public function singleImage(): bool
    {
        return $this->kind === 'image' && !$this->multiple;
    }

    /**
     * Returns a copy of the shared preview presentation
     */
    public function presentation(): AdminFilePresentation
    {
        return $this->presentation;
    }

    /**
     * Returns the fallback view to be displayed when the single image origin is missing
     */
    public function fallback(): ?string
    {
        return $this->fallback;
    }

    /**
     * Returns the alternative text for a single image preview
     */
    public function alt(): string
    {
        return $this->alt;
    }

    /**
     * Returns a compact admin thumbnail for the related editor summary
     */
    public function thumbnail(): AdminThumbnail
    {
        $file = $this->files[0] ?? null;
        $url = is_array($file) && is_string($file['preview_url'] ?? null)
            ? $file['preview_url']
            : null;

        return new AdminThumbnail(
            url: $url,
            alt: $this->alt,
            fallback: $this->fallback,
            size: 'detail',
            shape: $this->presentation === AdminFilePresentation::Avatar ? 'circle' : 'rounded',
            fileIdentity: [
                'module' => $this->moduleCode,
                'entity' => (string) $this->entityId,
                'usage' => $this->usage,
                'presentation' => 'thumbnail',
            ],
        );
    }

    /**
     * Returns the code of the module that owns the upload target
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the identifier of the entity owning the upload target
     */
    public function entityId(): int
    {
        return $this->entityId;
    }

    /**
     * Returns the target for business usage upload
     */
    public function usage(): string
    {
        return $this->usage;
    }
}
