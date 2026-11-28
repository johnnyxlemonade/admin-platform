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
 * Provides system media attached to a published CMS record
 */
interface PublishedMediaInterface
{
    /**
     * Returns the visible thumbnail image when one is available
     */
    public function getThumbnail(): ?FileMetadata;

    /**
     * Returns visible gallery images in their stored order
     *
     * @return list<FileMetadata>
     */
    public function getGallery(): array;

    /**
     * Returns visible attachments in their stored order
     *
     * @return list<FileMetadata>
     */
    public function getAttachments(): array;
}
