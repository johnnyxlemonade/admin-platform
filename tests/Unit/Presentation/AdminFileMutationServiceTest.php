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

namespace Lemonade\Admin\Tests\Unit\Presentation;

use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\Presentation\AdminFileMutationService;
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Context\DebugMode;
use Lemonade\Framework\Core\Context\Environment;
use Lemonade\Framework\Core\Context\Path;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Filesystem\DirectoryPathGenerator;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Filesystem\Manager\DirectoryManager;
use Lemonade\Framework\Filesystem\Manager\FileManager;
use Lemonade\Framework\Filesystem\Manager\LockManager;
use Lemonade\Framework\Image\ImageVariantCache;
use Lemonade\Framework\Image\ImageVariantPathResolver;
use Lemonade\Framework\Image\Value\EncodedImage;
use Lemonade\Framework\Image\Value\ImageAsset;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageOriginalReference;
use Lemonade\Framework\Image\Value\ImageQuality;
use Lemonade\Framework\Image\Value\ImageVariantDefinition;
use Lemonade\Framework\Upload\UploadPathPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Verifies cleanup of one immutable image source version
 */
final class AdminFileMutationServiceTest extends TestCase
{
    private string $root = '';

    /**
     * Prepares isolated storage and a separate public root
     */
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/lemonade-admin-file-mutation-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/public', 0700, true);
        mkdir($this->root . '/storage', 0700, true);
    }

    /**
     * Removes only the filesystem created by this test
     */
    protected function tearDown(): void
    {
        (new DirectoryManager())->delete($this->root);
    }

    /**
     * Verifies rollback cleanup without affecting another source version
     */
    public function testDeletionUsesStoredOriginalAndRemovesOnlyMatchingVariants(): void
    {
        [$service, $filesystem, $paths, $variants] = $this->service();
        $removed = $this->asset($paths, 'version-one');
        $retained = $this->asset($paths, 'version-two');
        $definition = new ImageVariantDefinition(
            new ImageDimensions(64, 64),
            ImageFormat::Webp,
            ImageQuality::fromInt(80),
        );
        $filesystem->write($paths->originalPath($removed), 'original-one', 0644);
        $filesystem->write($paths->originalPath($retained), 'original-two', 0644);
        foreach ([$removed, $retained] as $asset) {
            $variants->remember(
                $asset,
                $definition,
                static fn(): EncodedImage => new EncodedImage(
                    'variant',
                    ImageFormat::Webp,
                    new ImageDimensions(64, 64),
                ),
            );
        }

        $method = new \ReflectionMethod($service, 'deleteOriginal');
        $method->invoke($service, [
            'kind' => 'image',
            'asset_id' => 'asset-123',
            'source_version' => 'version-one',
            'storage_path' => $removed->original()->relativePath(),
            'mime_type' => 'image/png',
            'width' => 1,
            'height' => 1,
        ]);

        self::assertFileDoesNotExist($paths->originalPath($removed));
        self::assertDirectoryDoesNotExist($paths->variantDirectory($removed));
        self::assertFileExists($paths->originalPath($retained));
        self::assertFileExists($paths->variantPath($retained, $definition));
    }

    /**
     * Builds the mutation service with real image storage and unused database dependencies
     *
     * @return array{AdminFileMutationService,Filesystem,ImageVariantPathResolver,ImageVariantCache}
     */
    private function service(): array
    {
        $directory = new DirectoryManager();
        $filesystem = new Filesystem($directory, new FileManager(), new LockManager($directory));
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root, $this->root . '/public'),
            DebugMode::disabled(),
        );
        $paths = new ImageVariantPathResolver($context, new DirectoryPathGenerator());
        $variants = new ImageVariantCache($filesystem, $paths);

        return [
            new AdminFileMutationService(
                $this->withoutConstructor(AdminFileModel::class),
                $this->withoutConstructor(TransactionalEventProcessor::class),
                $this->withoutConstructor(LocalActorGuard::class),
                $paths,
                $variants,
                $filesystem,
                new UploadPathPolicy($context),
                $this->withoutConstructor(Database::class),
            ),
            $filesystem,
            $paths,
            $variants,
        ];
    }

    /**
     * Creates an image reference for one source version
     */
    private function asset(ImageVariantPathResolver $paths, string $sourceVersion): ImageAsset
    {
        return new ImageAsset(
            'asset-123',
            new ImageOriginalReference(
                relativePath: 'images/testing/asset-123/' . $sourceVersion . '/original.png',
                sourceVersion: $sourceVersion,
                format: ImageFormat::Png,
                dimensions: new ImageDimensions(1, 1),
            ),
        );
    }

    /**
     * Creates an unused dependency without starting its infrastructure
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function withoutConstructor(string $class): object
    {
        return (new \ReflectionClass($class))->newInstanceWithoutConstructor();
    }
}
