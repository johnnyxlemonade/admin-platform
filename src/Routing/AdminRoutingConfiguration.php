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
 * Urcuje hostem zvolenou zakladni cestu administrace
 */
final readonly class AdminRoutingConfiguration
{
    public string $basePath;

    /**
     * Normalizuje zakladni cestu bez trailing slash a URL casti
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
     * Sklada admin cestu z relativniho segmentu routy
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
     * Rozhoduje, zda cesta patri do admin namespace hosta
     */
    public function contains(string $path): bool
    {
        return $path === $this->basePath || str_starts_with($path, $this->basePath . '/');
    }
}
