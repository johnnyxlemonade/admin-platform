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

use DateTimeImmutable;
use JsonException;
use Lemonade\Framework\Core\Context\ApplicationContext;

/**
 * Reads the Admin asset manifest published to the public root of the host application
 */
final readonly class AdminAssetManifest
{
    /**
     * Sets the host configuration and context for searching the published manifest
     */
    public function __construct(
        private ApplicationContext $context,
        private AdminAssetConfiguration $configuration,
    ) {}

    /**
     * Returns the CSS assets associated with a stable Admin entry
     *
     * @return list<string>
     */
    public function styles(string $entry): array
    {
        $chunk = $this->entry($entry);
        if ($chunk === null) {
            return [];
        }

        $styles = str_ends_with($chunk['file'], '.css') ? [$chunk['file']] : [];

        return array_values(array_filter(
            array_map(
                fn(string $path): ?string => $this->assetUrl($path),
                array_values(array_unique([...$styles, ...$chunk['css']])),
            ),
            static fn(?string $url): bool => $url !== null,
        ));
    }

    /**
     * Returns the JavaScript asset associated with a stable Admin entry
     */
    public function script(string $entry): string
    {
        $chunk = $this->entry($entry);
        if ($chunk === null || !str_ends_with($chunk['file'], '.js')) {
            return '';
        }

        return $this->assetUrl($chunk['file']) ?? '';
    }

    /**
     * Verifies whether the published manifest contains CSS for the specified entry
     */
    public function hasStyles(string $entry): bool
    {
        return $this->styles($entry) !== [];
    }

    /**
     * Verifies whether the published manifest contains JavaScript for the specified entry
     */
    public function hasScript(string $entry): bool
    {
        return $this->script($entry) !== '';
    }

    /**
     * Returns the public URL of the static file from the Admin distribution
     */
    public function staticUrl(string $path, ?DateTimeImmutable $now = null): string
    {
        $url = $this->configuration->publicUrl($path);
        $version = ($now ?? new DateTimeImmutable())->format('o-\\WW');

        return $url . '?v=' . rawurlencode($version);
    }

    /**
     * Returns the absolute path to the manifest published by the host application
     */
    public function manifestPath(): string
    {
        return $this->context->publicPath($this->configuration->publicDirectory . '/.vite/manifest.json');
    }

    /**
     * Loads a single valid manifest entry
     *
     * @return array{file:string,css:list<string>}|null
     */
    private function entry(string $entry): ?array
    {
        $manifest = $this->manifest();
        if ($manifest === null) {
            return null;
        }

        foreach ($manifest as $chunk) {
            if (!is_array($chunk) || ($chunk['isEntry'] ?? false) !== true || ($chunk['name'] ?? null) !== $entry) {
                continue;
            }

            $file = $chunk['file'] ?? null;
            $css = $chunk['css'] ?? [];
            if (!is_string($file) || $file === '' || !is_array($css) || array_filter($css, static fn(mixed $path): bool => !is_string($path) || $path === '') !== []) {
                return null;
            }

            return ['file' => $file, 'css' => array_values($css)];
        }

        return null;
    }

    /**
     * Loads the published manifest without exposing errors to normal rendering
     *
     * @return array<string, mixed>|null
     */
    private function manifest(): ?array
    {
        $path = $this->manifestPath();
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        try {
            $contents = file_get_contents($path);
            $manifest = $contents === false ? null : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

            return is_array($manifest) ? $manifest : null;
        } catch (JsonException) {
            return null;
        }
    }

    /**
     * Builds the public URL only for a safe relative path from the manifest
     */
    private function assetUrl(string $path): ?string
    {
        if (str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        return $this->configuration->publicUrl($path);
    }
}
