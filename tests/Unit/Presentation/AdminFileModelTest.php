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
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\DatabaseResultInterface;
use PHPUnit\Framework\TestCase;

final class AdminFileModelTest extends TestCase
{
    public function testListsMultipleOwnerUsagesInOneOrderedQuery(): void
    {
        $result = self::createStub(DatabaseResultInterface::class);
        $result->method('result_array')->willReturn([
            [
                'id' => 14,
                'module_code' => 'cms.news',
                'entity_id' => 3,
                'usage' => 'attachment',
                'kind' => 'document',
                'media_category' => 'document',
                'original_filename' => 'program.pdf',
                'display_name' => 'Program slavnosti',
                'caption' => null,
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 1234,
                'width' => null,
                'height' => null,
                'sort_order' => 0,
            ],
            [
                'id' => 11,
                'module_code' => 'cms.news',
                'entity_id' => 3,
                'usage' => 'gallery',
                'kind' => 'image',
                'media_category' => 'image',
                'original_filename' => 'park.jpg',
                'display_name' => null,
                'caption' => 'Park',
                'extension' => 'jpg',
                'mime_type' => 'image/jpeg',
                'file_size' => 2345,
                'width' => 1600,
                'height' => 900,
                'sort_order' => 0,
            ],
        ]);
        $driver = $this->createMock(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->expects(self::once())
            ->method('query')
            ->willReturnCallback(function (string $sql, array|false $bindings) use ($result): DatabaseResultInterface {
                self::assertStringContainsString('usage IN (?, ?)', $sql);
                self::assertStringContainsString('ORDER BY usage ASC, sort_order ASC, id ASC', $sql);
                self::assertSame(['cms.news', 3, 'gallery', 'attachment'], $bindings);

                return $result;
            });

        $files = $this->model($driver)->listForEntityUsages(
            'cms.news',
            3,
            ['gallery', 'attachment'],
        );

        self::assertSame(14, $files[0]['id']);
        self::assertSame(11, $files[1]['id']);
    }

    public function testDoesNotQueryWhenNoUsageIsRequested(): void
    {
        $driver = $this->createMock(DatabaseDriverInterface::class);
        $driver->expects(self::never())->method('query');

        self::assertSame([], $this->model($driver)->listForEntityUsages('cms.news', 3, []));
    }

    public function testUpdatesBothPresentationValuesAndUsesNullForClearedCaption(): void
    {
        $driver = $this->createMock(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->expects(self::once())
            ->method('query')
            ->willReturnCallback(function (string $sql, array|false $bindings): bool {
                self::assertStringContainsString('UPDATE system_file SET display_name = ?, caption = ?, updated_at = ? WHERE id = ?', $sql);
                self::assertIsArray($bindings);
                self::assertSame(['Program slavnosti', null], array_slice($bindings, 0, 2));
                self::assertSame(14, $bindings[3]);

                return true;
            });
        $driver->expects(self::once())->method('affected_rows')->willReturn(1);

        $this->model($driver)->updatePresentation(14, 'Program slavnosti', null);
    }

    /**
     * Verifies that a finalized generic file saves a category derived from the MIME type
     */
    public function testUpdatesGenericFileMediaCategoryFromVerifiedMimeType(): void
    {
        $driver = $this->createMock(DatabaseDriverInterface::class);
        $driver->method('protect_identifiers')->willReturnCallback(static fn(string $identifier): string => $identifier);
        $driver->expects(self::once())
            ->method('query')
            ->willReturnCallback(function (string $sql, array|false $bindings): bool {
                self::assertStringContainsString('media_category = ?', $sql);
                self::assertIsArray($bindings);
                self::assertContains('document', $bindings);

                return true;
            });
        $driver->expects(self::once())->method('affected_rows')->willReturn(1);

        $this->model($driver)->updateFile(
            id: 14,
            originalFilename: 'program.pdf',
            extension: 'pdf',
            mimeType: 'application/pdf',
            fileSize: 1234,
            storagePath: 'admin/files/program.pdf',
        );
    }

    /**
     * Creates an Admin model for managing records, utilizing a shared read-only layer
     */
    private function model(DatabaseDriverInterface $driver): AdminFileModel
    {
        return new AdminFileModel($driver, new FileReadModel($driver));
    }
}
