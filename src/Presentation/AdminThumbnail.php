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

use InvalidArgumentException;

/**
 * Presents a unified presentation for either an image or a fallback for the Admin interface
 */
final readonly class AdminThumbnail
{
    /**
     * Sets an optional image URL, text alternative, and visual presentation
     *
     * @param array{module:string,entity:string,usage:string,presentation:string}|null $fileIdentity
     */
    public function __construct(
        private ?string $url,
        private string $alt,
        private ?string $fallback,
        private string $size,
        private string $shape,
        private ?array $fileIdentity = null,
    ) {
        if (!in_array($size, ['compact', 'detail'], true)) {
            throw new InvalidArgumentException('Admin thumbnail size must be compact or detail.');
        }
        if (!in_array($shape, ['circle', 'rounded'], true)) {
            throw new InvalidArgumentException('Admin thumbnail shape must be circle or rounded.');
        }
    }

    /**
     * Returns the canonical URL of the image variant, or null for fallback
     */
    public function url(): ?string
    {
        return $this->url;
    }

    /**
     * Returns the alternative text for the rendered image
     */
    public function alt(): string
    {
        return $this->alt;
    }

    /**
     * Returns a fallback text when an image is missing
     */
    public function fallback(): ?string
    {
        return $this->fallback;
    }

    /**
     * Returns the size of the presentation corresponding to the grid or details
     */
    public function size(): string
    {
        return $this->size;
    }

    /**
     * Returns the circular or rounded shape of the thumbnail
     */
    public function shape(): string
    {
        return $this->shape;
    }

    /**
     * Returns the shared file identity for refreshing related thumbnails on the client
     *
     * @return array{module:string,entity:string,usage:string,presentation:string}|null
     */
    public function fileIdentity(): ?array
    {
        return $this->fileIdentity;
    }

    /**
     * Converts the thumbnail into a stable server-to-client presentation representation
     *
     * @return array{url:string|null,alt:string,fallback:string|null,size:string,shape:string}
     */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'alt' => $this->alt,
            'fallback' => $this->fallback,
            'size' => $this->size,
            'shape' => $this->shape,
        ];
    }
}
