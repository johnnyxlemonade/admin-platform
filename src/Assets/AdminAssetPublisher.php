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

use FilesystemIterator;
use Lemonade\Framework\Core\Context\ApplicationContext;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Publishes the complete Admin distribution to the public root of the host application
 */
final readonly class AdminAssetPublisher
{
    /**
     * Sets the public root host and the package distribution configured for publishing
     */
    public function __construct(
        private ApplicationContext $context,
        private AdminAssetConfiguration $configuration,
        private ?string $distributionPath = null,
    ) {}

    /**
     * Copies the verified package distribution and removes outdated files in the target directory
     */
    public function publish(): void
    {
        $source = $this->distributionPath ?? self::distributionPath();
        $this->assertValidDistribution($source);

        $destination = $this->context->publicPath($this->configuration->publicDirectory);
        $this->clearDirectory($destination);
        $this->copyDirectory($source, $destination);
    }

    /**
     * Returns the root of the Admin distribution owned by the package
     */
    public static function distributionPath(): string
    {
        return dirname(__DIR__) . '/Resources/public';
    }

    /**
     * Verifies the manifest and all files referenced by it before changing the target host application directory
     */
    private function assertValidDistribution(string $source): void
    {
        $manifestPath = $source . '/.vite/manifest.json';
        if (!is_file($manifestPath) || !is_readable($manifestPath)) {
            throw new RuntimeException(sprintf('Admin asset distribution manifest is missing: %s.', $manifestPath));
        }

        $contents = file_get_contents($manifestPath);
        $manifest = $contents === false ? null : json_decode($contents, true);
        if (!is_array($manifest)) {
            throw new RuntimeException(sprintf('Admin asset distribution manifest is invalid: %s.', $manifestPath));
        }

        foreach ($manifest as $chunk) {
            if (!is_array($chunk)) {
                throw new RuntimeException('Admin asset distribution manifest contains an invalid chunk.');
            }

            foreach ([$chunk['file'] ?? null, ...(is_array($chunk['css'] ?? null) ? $chunk['css'] : [])] as $asset) {
                if (!is_string($asset) || !$this->isSafeAssetPath($asset) || !is_file($source . '/' . $asset)) {
                    throw new RuntimeException('Admin asset distribution manifest references a missing or unsafe asset.');
                }
            }
        }
    }

    /**
     * Determines whether the manifest only references assets from the current distribution
     */
    private function isSafeAssetPath(string $path): bool
    {
        return $path !== '' && !str_starts_with($path, '/') && !str_contains($path, '..') && !str_contains($path, '\\');
    }

    /**
     * Deletes only the previously created Admin destination before a complete synchronization
     */
    private function clearDirectory(string $directory): void
    {
        if (!file_exists($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());

                continue;
            }

            unlink($item->getPathname());
        }
    }

    /**
     * Copies all package files while preserving their relative paths
     */
    private function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0775, true);
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($items as $item) {
            $relativePath = substr($item->getPathname(), strlen($source) + 1);
            $target = $destination . '/' . $relativePath;
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0775, true);
                }

                continue;
            }

            copy($item->getPathname(), $target);
        }
    }
}
