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

namespace Lemonade\Admin\Routing;

use InvalidArgumentException;

/**
 * Specifies the base path for administration, chosen by the administrator
 */
final readonly class AdminRoutingConfiguration
{
    public string $basePath;

    /**
     * Normalizes the base path, removing trailing slashes and URL components
     */
    public function __construct(string $basePath = '/admin')
    {
        $basePath = trim($basePath);
        if ($basePath === '' || $basePath === '/' || !str_starts_with($basePath, '/') || str_contains($basePath, '?') || str_contains($basePath, '#')) {
            throw new InvalidArgumentException('Admin base path must be a non-root absolute path without query or fragment.');
        }

        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * Constructs an admin route from a relative route segment
     */
    public function path(string $path = ''): string
    {
        $path = trim($path);
        if ($path === '' || $path === '/') {
            return $this->basePath;
        }

        return $this->basePath . '/' . ltrim($path, '/');
    }

    /**
     * Determines whether the route belongs to the admin namespace of the host application
     */
    public function contains(string $path): bool
    {
        return $path === $this->basePath || str_starts_with($path, $this->basePath . '/');
    }
}
