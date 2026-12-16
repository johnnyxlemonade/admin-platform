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

use Lemonade\Admin\File\FileReadModel;
use Lemonade\Admin\Presentation\AdminFileImageAssetResolver;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\DatabaseResultInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that invalid persisted image metadata fails closed at the resolver boundary
 */
final class AdminFileImageAssetResolverTest extends TestCase
{
    /**
     * @param array<string,int|string|null> $overrides
     */
    #[DataProvider('invalidMetadata')]
    public function testInvalidImageMetadataReturnsNoAsset(array $overrides): void
    {
        $result = self::createStub(DatabaseResultInterface::class);
        $result->method('row_array')->willReturn(array_replace($this->metadata(), $overrides));
        $driver = self::createStub(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(
            static fn(string $identifier): string => $identifier,
        );
        $driver->method('query')->willReturn($result);

        $asset = (new AdminFileImageAssetResolver(new FileReadModel($driver)))->resolve(17);

        self::assertNull($asset);
    }

    /**
     * @return iterable<string,array{array<string,int|string|null>}>
     */
    public static function invalidMetadata(): iterable
    {
        yield 'unsupported MIME' => [['mime_type' => 'image/gif']];
        yield 'invalid dimensions' => [['width' => 0]];
        yield 'unsafe storage path' => [['storage_path' => '../outside.jpg']];
    }

    /**
     * @return array<string,int|string|null>
     */
    private function metadata(): array
    {
        return [
            'id' => 17,
            'module_code' => 'cms.news',
            'entity_id' => 3,
            'usage' => 'gallery',
            'kind' => 'image',
            'media_category' => 'image',
            'asset_id' => 'asset-id',
            'source_version' => 'source-version',
            'storage_path' => 'images/a1/b2/c3/original.jpg',
            'original_filename' => 'original.jpg',
            'display_name' => null,
            'caption' => null,
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 123,
            'width' => 1200,
            'height' => 800,
            'sort_order' => 0,
            'created_at' => '2026-12-16 10:00:00',
            'updated_at' => '2026-12-16 10:00:00',
        ];
    }
}
