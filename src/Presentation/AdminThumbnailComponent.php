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

use Lemonade\Image\ImageUrlGenerator;

/**
 * Creates a unified Admin presentation for registered image variants and fallbacks
 */
final readonly class AdminThumbnailComponent
{
    /**
     * Sets the generator for canonical URLs of registered image variants
     */
    public function __construct(private ImageUrlGenerator $images) {}

    /**
     * Generates a thumbnail with a URL based on the global file ID
     */
    public function image(
        int $fileId,
        string $alt = '',
        ?string $fallback = null,
        string $size = 'compact',
        string $shape = 'rounded',
        string $presentation = 'thumbnail',
    ): AdminThumbnail {
        return new AdminThumbnail(
            url: $this->images->url($this->variant($presentation), $fileId),
            alt: $alt,
            fallback: $fallback,
            size: $size,
            shape: $shape,
        );
    }

    /**
     * Converts the shared presentation mode to a single, permitted shared image variant
     */
    private function variant(string $presentation): string
    {
        return match ($presentation) {
            'datagrid' => 'admin-datagrid',
            'thumbnail' => 'admin-thumb',
            'preview' => 'admin-preview',
            default => throw new \InvalidArgumentException('Admin thumbnail presentation is invalid.'),
        };
    }

    /**
     * Creates a thumbnail without an image request, displaying only the presentation fallback
     */
    public function fallback(
        ?string $fallback = null,
        string $size = 'compact',
        string $shape = 'rounded',
    ): AdminThumbnail {
        return new AdminThumbnail(
            url: null,
            alt: '',
            fallback: $fallback,
            size: $size,
            shape: $shape,
        );
    }
}
