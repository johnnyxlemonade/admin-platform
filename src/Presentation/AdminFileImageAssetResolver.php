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

use Lemonade\Admin\File\FileReadModel;
use Lemonade\Framework\Image\Exception\ImageValidationException;
use Lemonade\Framework\Image\Value\ImageAsset;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageOriginalReference;
use Lemonade\Image\Contract\ImageAssetResolverInterface;

/**
 * Builds a Framework image asset from active shared file metadata
 */
final readonly class AdminFileImageAssetResolver implements ImageAssetResolverInterface
{
    /**
     * Connects shared file metadata and the canonical original path resolver
     */
    public function __construct(private FileReadModel $files) {}

    /**
     * Reads image metadata and its owner by global file ID
     */
    public function resolve(int $fileId): ?ImageAsset
    {
        $file = $this->files->findFile($fileId, 'image');
        if (
            $file === null
            || $file->assetId() === null
            || $file->sourceVersion() === null
            || $file->storagePath() === null
            || $file->width() === null
            || $file->height() === null
        ) {
            return null;
        }

        try {
            $format = ImageFormat::fromMimeType($file->mimeType());
            $dimensions = new ImageDimensions($file->width(), $file->height());
            $original = new ImageOriginalReference(
                relativePath: $file->storagePath(),
                sourceVersion: $file->sourceVersion(),
                format: $format,
                dimensions: $dimensions,
            );
        } catch (\InvalidArgumentException|ImageValidationException) {
            return null;
        }

        return new ImageAsset($file->assetId(), $original);
    }
}
