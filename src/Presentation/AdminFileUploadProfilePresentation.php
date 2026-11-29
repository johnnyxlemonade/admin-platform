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
 * Retrieves data derived from the upload profile for the shared Admin upload UI
 */
final readonly class AdminFileUploadProfilePresentation
{
    /**
     * Sets the browser's `Accept` header, displayed file extensions, and file size limit
     *
     * @param list<string> $allowedExtensions
     */
    public function __construct(
        private string $accept,
        private array $allowedExtensions,
        private int $maxBytes,
        private string $maxSizeLabel,
    ) {}

    /**
     * Returns the browser's `Accept` attribute, constructed from the authoritative profile
     */
    public function accept(): string
    {
        return $this->accept;
    }

    /**
     * Returns the file extensions that are allowed to be displayed as upload chips
     *
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return $this->allowedExtensions;
    }

    /**
     * Returns the maximum file size in bytes for the contract client
     */
    public function maxBytes(): int
    {
        return $this->maxBytes;
    }

    /**
     * Returns a locally independent, readable size limit
     */
    public function maxSizeLabel(): string
    {
        return $this->maxSizeLabel;
    }
}
