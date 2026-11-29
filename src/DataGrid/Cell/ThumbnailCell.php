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

namespace Lemonade\Admin\DataGrid\Cell;

use InvalidArgumentException;
use Lemonade\Admin\Presentation\AdminThumbnail;

/**
 * Displays a shared thumbnail alongside the primary and supplementary text within a cell
 */
final readonly class ThumbnailCell implements DataGridCell
{
    /**
     * Creates a cell with a shared thumbnail presentation and an optional link
     */
    public function __construct(
        private string $value,
        private AdminThumbnail $thumbnail,
        private string $secondary,
        private ?string $url = null,
        private bool $download = false,
    ) {
        if ($url === '' || ($download && $url === null)) {
            throw new InvalidArgumentException('DataGrid thumbnail URL must not be empty.');
        }
    }

    /**
     * Returns the main cell content
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns a unified image representation or a fallback
     */
    public function thumbnail(): AdminThumbnail
    {
        return $this->thumbnail;
    }

    /**
     * Returns the secondary cell text
     */
    public function secondary(): string
    {
        return $this->secondary;
    }

    /**
     * Returns the optional primary text address
     */
    public function url(): ?string
    {
        return $this->url;
    }

    /**
     * Determines whether the link redirects the browser to a file download
     */
    public function download(): bool
    {
        return $this->download;
    }
}
