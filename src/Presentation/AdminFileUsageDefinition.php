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

use Lemonade\Framework\Upload\Config\ImageUploadProfileConfig;

/**
 * Describes a single, authorized file usage module without persistence details
 */
final readonly class AdminFileUsageDefinition
{
    /**
     * Sets the module usage, file type, and presentation capability
     */
    public function __construct(
        private string $moduleCode,
        private string $usage,
        private string $kind,
        private string $profile,
        private bool $multiple,
        private bool $sortable,
        private AdminFilePresentation $presentation = AdminFilePresentation::Standard,
        private ?string $imageProfile = null,
    ) {
        if ($this->imageProfile !== null && $this->kind !== 'file') {
            throw new \InvalidArgumentException('Only file usages may define an image profile.');
        }
    }

    /**
     * Returns the code of the module that owns the usage
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns a stable business usage code
     */
    public function usage(): string
    {
        return $this->usage;
    }

    /**
     * Returns the image or file type
     */
    public function kind(): string
    {
        return $this->kind;
    }

    /**
     * Returns the framework upload profile
     */
    public function profile(): string
    {
        return $this->profile;
    }

    /**
     * Returns an optional image profile for a polymorphic generic file usage
     */
    public function imageProfile(): ?string
    {
        return $this->imageProfile;
    }

    /**
     * Selects the upload kind and profile before the chunk session based on the usage declaration and image extension
     *
     * @return array{kind:string,profile:string}
     */
    public function uploadPipeline(string $filename, ?ImageUploadProfileConfig $imageProfile): array
    {
        if ($this->imageProfile === null) {
            return ['kind' => $this->kind, 'profile' => $this->profile];
        }
        if (!$imageProfile instanceof ImageUploadProfileConfig) {
            throw new \OutOfBoundsException('Image upload profile is not configured.');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, $imageProfile->allowedExtensions(), true)) {
            return ['kind' => 'image', 'profile' => $this->imageProfile];
        }

        return ['kind' => $this->kind, 'profile' => $this->profile];
    }

    /**
     * Determines whether the target can contain multiple files
     */
    public function multiple(): bool
    {
        return $this->multiple;
    }

    /**
     * Determines whether the collection supports reordering
     */
    public function sortable(): bool
    {
        return $this->sortable;
    }

    /**
     * Returns a shared editor presentation usage without affecting transport
     */
    public function presentation(): AdminFilePresentation
    {
        return $this->presentation;
    }
}
