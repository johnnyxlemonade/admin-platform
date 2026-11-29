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

use JsonException;

/**
 * Transfers an authorized file upload target from the server to the rich-text component
 */
final readonly class AdminRichTextFileUploadTarget
{
    /**
     * Sets the target owner, public URL, and existing chunk endpoints for rich text files
     */
    public function __construct(
        private string $moduleCode,
        private int $entityId,
        private string $usage,
        private string $collectionUrl,
        private string $removeUrlTemplate,
        private string $startUrl,
        private string $appendUrlTemplate,
        private string $completeUrlTemplate,
        private string $abortUrlTemplate,
        private string $publicDownloadUrlTemplate,
        private AdminFileUploadProfilePresentation $profile,
    ) {}

    /**
     * Serializes the explicit target into a secure data attribute format for the editor
     *
     * @throws JsonException
     */
    public function toJson(): string
    {
        return json_encode([
            'module' => $this->moduleCode,
            'entity' => $this->entityId,
            'usage' => $this->usage,
            'kind' => 'file',
            'collectionUrl' => $this->collectionUrl,
            'removeUrlTemplate' => $this->removeUrlTemplate,
            'startUrl' => $this->startUrl,
            'appendUrlTemplate' => $this->appendUrlTemplate,
            'completeUrlTemplate' => $this->completeUrlTemplate,
            'abortUrlTemplate' => $this->abortUrlTemplate,
            'publicDownloadUrlTemplate' => $this->publicDownloadUrlTemplate,
            'accept' => $this->profile->accept(),
            'allowedExtensions' => $this->profile->allowedExtensions(),
            'maxBytes' => $this->profile->maxBytes(),
            'maxSizeLabel' => $this->profile->maxSizeLabel(),
        ], JSON_THROW_ON_ERROR);
    }
}
