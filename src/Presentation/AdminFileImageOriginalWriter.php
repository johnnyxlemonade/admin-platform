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

use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Image\Contract\ImageFileWriterInterface;
use Lemonade\Framework\Image\ImageVariantPathResolver;
use Lemonade\Framework\Image\Value\EncodedImage;
use Lemonade\Framework\Image\Value\ImageAsset;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Lemonade\Image\ImageOriginalMetadata;

/**
 * Writes a finalized image upload to private canonical original storage
 */
final readonly class AdminFileImageOriginalWriter
{
    /**
     * Connects finalized upload reads, the canonical path resolver, and the writer
     */
    public function __construct(
        private Filesystem $filesystem,
        private ImageVariantPathResolver $paths,
        private ImageFileWriterInterface $writer,
    ) {}

    /**
     * Writes an already validated and decoded image without repeating upload validation
     *
     * @return array{sourceVersion:string,metadata:ImageOriginalMetadata}
     */
    public function write(string $assetId, UploadedImage $uploaded, string $originalFilename): array
    {
        $contents = $this->filesystem->read($uploaded->storedPath());
        if (strlen($contents) !== $uploaded->sizeBytes()) {
            throw new \RuntimeException('Finalized image size changed before canonical publication.');
        }

        $format = ImageFormat::fromMimeType($uploaded->mimeType());
        $dimensions = new ImageDimensions($uploaded->width(), $uploaded->height());
        $encoded = new EncodedImage($contents, $format, $dimensions);
        $sourceVersion = bin2hex(random_bytes(32));
        $original = $this->paths->originalReference(
            $assetId,
            $sourceVersion,
            $format,
            $dimensions,
        );
        $this->writer->write(
            $encoded,
            $this->paths->originalPath(new ImageAsset($assetId, $original)),
        );

        return [
            'sourceVersion' => $sourceVersion,
            'metadata' => new ImageOriginalMetadata(
                originalFilename: basename($originalFilename),
                format: $format,
                size: $uploaded->sizeBytes(),
                width: $uploaded->width(),
                height: $uploaded->height(),
            ),
        ];
    }
}
