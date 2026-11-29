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

/**
 * Displays a link in the table cell
 */
final readonly class LinkCell implements DataGridCell
{
    /**
     * Creates a link cell with an optional modal
     */
    public function __construct(
        private string $value,
        private string $url,
        private ?string $modalUrl = null,
        private ?string $modalSize = null,
    ) {
        if ($url === '') {
            throw new InvalidArgumentException('DataGrid link URL must not be empty.');
        }
    }

    /**
     * Returns the link text
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns the target URL of the link
     */
    public function url(): string
    {
        return $this->url;
    }

    /**
     * Returns an optional modal URL
     */
    public function modalUrl(): ?string
    {
        return $this->modalUrl;
    }

    /**
     * Returns the optional modal size
     */
    public function modalSize(): ?string
    {
        return $this->modalSize;
    }
}
