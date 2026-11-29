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

namespace Lemonade\Admin\Tests\Unit\Assets;

use DateTimeImmutable;
use Lemonade\Admin\Assets\AdminAssetConfiguration;
use Lemonade\Admin\Assets\AdminAssetManifest;
use Lemonade\Admin\Assets\AdminAssetPublisher;
use Lemonade\Framework\Core\Context\ApplicationContextFactory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Verifies the publication of package-owned Admin distributions to the isolated host public root
 */
final class AdminAssetPublisherTest extends TestCase
{
    /**
     * Transfers the manifest and assets, removes any remaining files, and does not affect the frontend destination
     */
    public function testItPublishesTheDistributionAndKeepsFrontendAssetsUntouched(): void
    {
        $root = $this->temporaryDirectory();
        $distribution = $root . '/package-dist';
        $public = $root . '/public';
        mkdir($distribution . '/.vite', 0775, true);
        mkdir($distribution . '/assets', 0775, true);
        mkdir($public . '/assets/admin', 0775, true);
        mkdir($public . '/assets/frontend', 0775, true);
        file_put_contents($distribution . '/assets/admin.js', 'admin');
        file_put_contents($distribution . '/assets/admin.css', 'css');
        file_put_contents($distribution . '/assets/auth.js', 'auth');
        file_put_contents($distribution . '/assets/installer.js', 'installer');
        file_put_contents($distribution . '/assets/vendor.css', 'vendor');
        file_put_contents($distribution . '/.vite/manifest.json', json_encode([
            'admin' => [
                'file' => 'assets/admin.js',
                'css' => ['assets/admin.css'],
                'isEntry' => true,
                'name' => 'admin',
            ],
            'auth' => [
                'file' => 'assets/auth.js',
                'isEntry' => true,
                'name' => 'auth',
            ],
            'installer' => [
                'file' => 'assets/installer.js',
                'isEntry' => true,
                'name' => 'installer',
            ],
            'vendor' => [
                'file' => 'assets/vendor.css',
                'isEntry' => true,
                'name' => 'vendor',
            ],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($public . '/assets/admin/stale.js', 'stale');
        file_put_contents($public . '/assets/frontend/keep.js', 'frontend');

        $configuration = new AdminAssetConfiguration();
        $context = (new ApplicationContextFactory())->create($root, ['APP_ENV' => 'testing']);
        (new AdminAssetPublisher($context, $configuration, $distribution))->publish();

        self::assertFileExists($public . '/assets/admin/.vite/manifest.json');
        self::assertFileExists($public . '/assets/admin/assets/admin.js');
        self::assertFileDoesNotExist($public . '/assets/admin/stale.js');
        self::assertFileExists($public . '/assets/frontend/keep.js');
        $manifest = new AdminAssetManifest($context, $configuration);
        self::assertSame('/assets/admin/assets/admin.js', $manifest->script('admin'));
        self::assertSame('/assets/admin/assets/auth.js', $manifest->script('auth'));
        self::assertSame('/assets/admin/assets/installer.js', $manifest->script('installer'));
        self::assertSame(['/assets/admin/assets/vendor.css'], $manifest->styles('vendor'));
        self::assertSame('/assets/admin/js/core/theme.js?v=2026-W39', $manifest->staticUrl('js/core/theme.js', new DateTimeImmutable('2026-09-22T12:00:00+00:00')));
    }

    /**
     * Rejects a missing package manifest before modifying the host public destination
     */
    public function testItRejectsADistributionWithoutManifest(): void
    {
        $root = $this->temporaryDirectory();
        $distribution = $root . '/package-dist';
        mkdir($distribution, 0775, true);
        $configuration = new AdminAssetConfiguration('/assets/admin/', 'assets/admin');
        $context = (new ApplicationContextFactory())->create($root, ['APP_ENV' => 'testing']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('distribution manifest is missing');

        (new AdminAssetPublisher($context, $configuration, $distribution))->publish();
    }

    /**
     * Preserves the public URL chosen by the host, independently of default host URLs
     */
    public function testItUsesTheConfiguredPublicBaseUrl(): void
    {
        $configuration = new AdminAssetConfiguration('/backoffice-assets/', 'static/admin');

        self::assertSame('/backoffice-assets/js/core/theme.js', $configuration->publicUrl('js/core/theme.js'));
        self::assertSame('static/admin', $configuration->publicDirectory);
    }

    /**
     * Degrades rendering without an asset, while the installer may evaluate the state as an error
     */
    public function testItReturnsNoEntriesWhenThePublishedManifestIsMissing(): void
    {
        $root = $this->temporaryDirectory();
        $configuration = new AdminAssetConfiguration('/assets/admin/', 'assets/admin');
        $context = (new ApplicationContextFactory())->create($root, ['APP_ENV' => 'testing']);
        $manifest = new AdminAssetManifest($context, $configuration);

        self::assertSame('', $manifest->script('admin'));
        self::assertSame([], $manifest->styles('vendor'));
    }

    /**
     * Creates an isolated file system root for the DB-free publishing contract
     */
    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/lemonade-admin-assets-' . bin2hex(random_bytes(8));
        mkdir($directory, 0775, true);

        return $directory;
    }
}
