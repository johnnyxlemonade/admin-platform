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
 * Classifies the MIME type verified by the server for the file directory
 */
enum MediaCategory: string
{
    case Image = 'image';
    case Document = 'document';
    case Video = 'video';
    case Other = 'other';

    /**
     * Determines the stable media category based on the stored MIME type
     */
    public static function classify(string $mimeType): self
    {
        $normalizedMimeType = strtolower(trim(explode(';', $mimeType, 2)[0]));

        if (str_starts_with($normalizedMimeType, 'image/')) {
            return self::Image;
        }

        if (str_starts_with($normalizedMimeType, 'video/')) {
            return self::Video;
        }

        if (str_starts_with($normalizedMimeType, 'text/') || in_array($normalizedMimeType, self::documentMimeTypes(), true)) {
            return self::Document;
        }

        return self::Other;
    }

    /**
     * Returns the standard MIME types for office and OpenDocument files
     *
     * @return list<string>
     */
    private static function documentMimeTypes(): array
    {
        return [
            'application/pdf',
            'application/rtf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.oasis.opendocument.text',
            'application/vnd.oasis.opendocument.spreadsheet',
            'application/vnd.oasis.opendocument.presentation',
        ];
    }
}
