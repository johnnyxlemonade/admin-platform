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

use Lemonade\Framework\Upload\UploadPathPolicy;

/**
 * Resolves stored file metadata to the single private original location
 */
final readonly class AdminFileOriginalPathResolver
{
    /**
     * Connects database storage keys to the private upload root
     */
    public function __construct(
        private UploadPathPolicy $paths,
    ) {}

    /**
     * Resolves complete image or generic file metadata to its canonical original path
     *
     * @param array<string,mixed> $metadata
     */
    public function pathFor(array $metadata): ?string
    {
        if (!in_array($metadata['kind'] ?? null, ['file', 'image'], true)) {
            return null;
        }

        try {
            $storagePath = $metadata['storage_path'] ?? null;
            if (!is_string($storagePath)) {
                return null;
            }

            return $this->paths->resolveStoragePath($storagePath);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
