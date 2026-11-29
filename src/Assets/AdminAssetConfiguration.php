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

namespace Lemonade\Admin\Assets;

use InvalidArgumentException;

/**
 * Specifies the publicly accessible URL and target destination for published Admin assets, as chosen by the host application
 */
final readonly class AdminAssetConfiguration
{
    public string $publicBaseUrl;

    public string $publicDirectory;

    /**
     * Normalizes the public URL and the target path under the public root
     */
    public function __construct(
        string $publicBaseUrl = '/assets/admin/',
        string $publicDirectory = 'assets/admin',
    ) {
        if (
            !str_starts_with($publicBaseUrl, '/')
            || str_contains($publicBaseUrl, '?')
            || str_contains($publicBaseUrl, '#')
        ) {
            throw new InvalidArgumentException('Admin asset base URL must be an absolute path without query or fragment.');
        }

        $directory = trim($publicDirectory, '/');
        if ($directory === '' || str_contains($directory, '..') || str_contains($directory, '\\')) {
            throw new InvalidArgumentException('Admin asset public directory must be a safe non-empty relative path.');
        }

        $this->publicBaseUrl = rtrim($publicBaseUrl, '/') . '/';
        $this->publicDirectory = $directory;
    }

    /**
     * Creates the public URL for a file from the Admin distribution
     */
    public function publicUrl(string $path): string
    {
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            throw new InvalidArgumentException('Admin asset path must be a safe non-empty relative path.');
        }

        return $this->publicBaseUrl . $path;
    }
}
