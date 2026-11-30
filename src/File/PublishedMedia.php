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
 * Carries system media prepared for a published CMS projection
 */
final readonly class PublishedMedia
{
    /**
     * @param list<FileMetadata> $gallery
     * @param list<FileMetadata> $attachments
     */
    public function __construct(
        private ?FileMetadata $thumbnail,
        private array $gallery,
        private array $attachments,
    ) {}

    public function getThumbnail(): ?FileMetadata
    {
        return $this->thumbnail;
    }

    /**
     * @return list<FileMetadata>
     */
    public function getGallery(): array
    {
        return $this->gallery;
    }

    /**
     * @return list<FileMetadata>
     */
    public function getAttachments(): array
    {
        return $this->attachments;
    }
}
