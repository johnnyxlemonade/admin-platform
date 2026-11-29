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
 * Declares the file capability module without exposing transport details to consumers
 */
final readonly class AdminFileCapabilities
{
    /**
     * @param AdminFilePresentation|null $thumbnail Presentation of the primary image, or null
     */
    public function __construct(
        public ?AdminFilePresentation $thumbnail = null,
        public bool $gallery = false,
        public bool $attachments = false,
        public bool $richTextImages = false,
        public bool $richTextFiles = false,
    ) {}
}
