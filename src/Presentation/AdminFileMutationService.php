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

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Image\ImageVariantCache;
use Lemonade\Framework\Image\ImageVariantPathResolver;
use Lemonade\Framework\Image\Value\ImageAsset;
use Lemonade\Framework\Image\Value\ImageDimensions;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageOriginalReference;
use Lemonade\Framework\Upload\UploadPathPolicy;
use Lemonade\Framework\Upload\ValueObject\UploadedFile;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Lemonade\Image\ImageOriginalMetadata;

/**
 * Persists shared file metadata and audits permanent file removal
 */
final readonly class AdminFileMutationService
{
    /**
     * Connects file metadata, audit transactions, and Framework storage
     */
    public function __construct(
        private AdminFileModel $files,
        private TransactionalEventProcessor $events,
        private LocalActorGuard $actors,
        private ImageVariantPathResolver $paths,
        private ImageVariantCache $variants,
        private Filesystem $filesystem,
        private UploadPathPolicy $storagePaths,
        private Database $database,
    ) {}

    /**
     * Binds one finalized image original to its owner without rewriting its payload
     */
    public function saveImageUpload(
        string $module,
        int $entityId,
        string $usage,
        string $originalFilename,
        UploadedImage $uploaded,
        bool $multiple,
        bool $retainOnFailure = false,
    ): int {
        $storagePath = $this->storageKey($uploaded);

        try {
            return $this->files->withStoragePathLock(
                $storagePath,
                function () use ($module, $entityId, $usage, $originalFilename, $uploaded, $multiple, $storagePath): int {
                    $existingBinding = $this->files->findByStoragePath($storagePath);
                    if ($existingBinding !== null) {
                        if (
                            $existingBinding['module_code'] !== $module
                            || (int) $existingBinding['entity_id'] !== $entityId
                            || $existingBinding['usage'] !== $usage
                            || $existingBinding['kind'] !== 'image'
                        ) {
                            throw new \RuntimeException('Finalized image is already bound to another target.');
                        }

                        return (int) $existingBinding['id'];
                    }

                    if ($multiple) {
                        return $this->persistImageUpload(
                            $module,
                            $entityId,
                            $usage,
                            $originalFilename,
                            $uploaded,
                            $storagePath,
                            null,
                        );
                    }

                    return $this->files->withSingleTargetLock(
                        $module,
                        $entityId,
                        $usage,
                        fn(): int => $this->persistImageUpload(
                            $module,
                            $entityId,
                            $usage,
                            $originalFilename,
                            $uploaded,
                            $storagePath,
                            $this->files->findForEntity($module, $entityId, $usage),
                        ),
                    );
                },
            );
        } catch (AdminFilePhysicalCleanupException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            if (!$retainOnFailure && $this->files->findByStoragePath($storagePath) === null) {
                $this->filesystem->delete($uploaded->storedPath());
            }

            throw $exception;
        }
    }

    /**
     * Persists one immutable image source while holding the applicable target lock
     *
     * @param array<string,mixed>|null $existing
     */
    private function persistImageUpload(
        string $module,
        int $entityId,
        string $usage,
        string $originalFilename,
        UploadedImage $uploaded,
        string $storagePath,
        ?array $existing,
    ): int {
        $actor = $this->actors->requireLocalUser();
        $replacement = $existing !== null;
        $assetId = $existing !== null && $existing['kind'] === 'image' && is_string($existing['asset_id']) && $existing['asset_id'] !== ''
            ? $existing['asset_id']
            : bin2hex(random_bytes(16));
        $sourceVersion = bin2hex(random_bytes(32));
        $format = ImageFormat::fromMimeType($uploaded->mimeType());
        $metadata = new ImageOriginalMetadata(
            originalFilename: basename($originalFilename),
            format: $format,
            size: $uploaded->sizeBytes(),
            width: $uploaded->width(),
            height: $uploaded->height(),
        );
        $oldSourceVersion = $existing === null ? null : $this->sourceVersion($existing);
        $eventCode = $replacement ? 'system.files.replaced' : 'system.files.uploaded';

        return $this->events->execute(
            AuditActor::user($actor->id()),
            function (TransactionalEventCollector $events) use ($module, $entityId, $usage, $assetId, $sourceVersion, $storagePath, $metadata, $replacement, $existing, $oldSourceVersion, $eventCode): int {
                $fileId = $replacement
                    ? (int) $existing['id']
                    : $this->files->createIdentity($module, $entityId, $usage, 'image');
                $this->files->updateImageSource($fileId, $assetId, $sourceVersion, $storagePath, $metadata);
                if ($replacement && $existing !== null && ($existing['storage_path'] ?? null) !== $storagePath) {
                    $this->afterCommitDelete($existing);
                }
                $events->record(new DomainEvent(
                    $eventCode,
                    $module,
                    'system_file',
                    (string) $fileId,
                    $this->payload(
                        fileId: $fileId,
                        module: $module,
                        entityId: $entityId,
                        usage: $usage,
                        kind: 'image',
                        metadata: $metadata,
                        sourceVersion: $sourceVersion,
                        oldSourceVersion: $oldSourceVersion,
                    ),
                ));

                return $fileId;
            },
        );
    }

    /**
     * Binds a completed generic upload to its owner and usage
     */
    public function saveGenericUpload(
        string $module,
        int $entityId,
        string $usage,
        string $originalFilename,
        UploadedFile $uploaded,
        bool $multiple,
        bool $retainOnFailure = false,
    ): int {
        $storagePath = $this->storageKey($uploaded);

        try {
            return $this->files->withStoragePathLock(
                $storagePath,
                function () use ($module, $entityId, $usage, $originalFilename, $uploaded, $multiple, $storagePath): int {
                    $existingBinding = $this->files->findByStoragePath($storagePath);
                    if ($existingBinding !== null) {
                        if (
                            $existingBinding['module_code'] !== $module
                            || (int) $existingBinding['entity_id'] !== $entityId
                            || $existingBinding['usage'] !== $usage
                            || $existingBinding['kind'] !== 'file'
                        ) {
                            throw new \RuntimeException('Finalized file is already bound to another target.');
                        }

                        return (int) $existingBinding['id'];
                    }

                    if ($multiple) {
                        return $this->persistGenericUpload($module, $entityId, $usage, $originalFilename, $uploaded, true);
                    }

                    return $this->files->withSingleTargetLock(
                        $module,
                        $entityId,
                        $usage,
                        fn(): int => $this->persistGenericUpload($module, $entityId, $usage, $originalFilename, $uploaded, false),
                    );
                },
            );
        } catch (AdminFilePhysicalCleanupException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            if (!$retainOnFailure && $this->files->findByStoragePath($storagePath) === null) {
                $this->filesystem->delete($uploaded->storedPath());
            }

            throw $exception;
        }
    }

    /**
     * Persists generic file metadata and audit for a single or multiple usage
     */
    private function persistGenericUpload(
        string $module,
        int $entityId,
        string $usage,
        string $originalFilename,
        UploadedFile $uploaded,
        bool $multiple,
    ): int {
        $actor = $this->actors->requireLocalUser();
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        $existing = $multiple ? null : $this->files->findForEntity($module, $entityId, $usage);

        return $this->events->execute(
            AuditActor::user($actor->id()),
            function (TransactionalEventCollector $events) use ($module, $entityId, $usage, $originalFilename, $extension, $uploaded, $existing): int {
                if ($existing !== null) {
                    $fileId = (int) $existing['id'];
                    $this->files->updateFile($fileId, $originalFilename, $extension, $uploaded->mimeType(), $uploaded->sizeBytes(), $this->storageKey($uploaded));
                    $this->afterCommitDelete($existing);
                } else {
                    $fileId = $this->files->createFile(
                        module: $module,
                        entityId: $entityId,
                        usage: $usage,
                        originalFilename: $originalFilename,
                        extension: $extension,
                        mimeType: $uploaded->mimeType(),
                        fileSize: $uploaded->sizeBytes(),
                        storagePath: $this->storageKey($uploaded),
                    );
                }
                $events->record(new DomainEvent(
                    $existing === null ? 'system.files.uploaded' : 'system.files.replaced',
                    $module,
                    'system_file',
                    (string) $fileId,
                    [
                        'file_id' => $fileId,
                        'module_code' => $module,
                        'entity_id' => $entityId,
                        'usage' => $usage,
                        'kind' => 'file',
                        'original_filename' => $originalFilename,
                        'mime_type' => $uploaded->mimeType(),
                        'file_size' => $uploaded->sizeBytes(),
                    ],
                ));

                return $fileId;
            },
        );
    }

    /**
     * Permanently removes a file through central media management
     */
    public function removeForManagement(int $fileId): void
    {
        $file = $this->files->findForManagement($fileId);
        if ($file === null) {
            throw new \RuntimeException('File not found.');
        }

        $actor = $this->actors->requireLocalUser();
        $this->files->withSingleTargetLock(
            (string) $file['module_code'],
            (int) $file['entity_id'],
            (string) $file['usage'],
            function () use ($fileId, $actor): void {
                $current = $this->files->findForManagement($fileId);
                if ($current === null) {
                    throw new \RuntimeException('File not found.');
                }
                $this->removeOne($current, AuditActor::user($actor->id()), 'system.media');
            },
        );
    }

    /**
     * Removes a file only when it belongs to the authorized target
     */
    public function removeTargetFile(string $module, int $entityId, string $usage, int $fileId): void
    {
        $actor = $this->actors->requireLocalUser();
        $this->files->withSingleTargetLock($module, $entityId, $usage, function () use ($module, $entityId, $usage, $fileId, $actor): void {
            $file = $this->files->findForTarget($module, $entityId, $usage, $fileId);
            if ($file === null) {
                throw new \RuntimeException('File not found.');
            }
            $this->removeOne($file, AuditActor::user($actor->id()), $module);
        });
    }

    /**
     * Updates presentation metadata for a file owned by the authorized target
     *
     * @return array<string,mixed>
     */
    public function updateTargetFilePresentation(string $module, int $entityId, string $usage, int $fileId, string $displayName, ?string $caption): array
    {
        $file = $this->files->findForTarget($module, $entityId, $usage, $fileId);
        if ($file === null) {
            throw new \RuntimeException('File not found.');
        }
        if (($file['display_name'] ?? null) === $displayName && ($file['caption'] ?? null) === $caption) {
            return $file;
        }

        $actor = $this->actors->requireLocalUser();
        $this->events->execute(
            AuditActor::user($actor->id()),
            function (TransactionalEventCollector $events) use ($module, $entityId, $usage, $fileId, $displayName, $caption): void {
                $this->files->updatePresentation($fileId, $displayName, $caption);
                $events->record(new DomainEvent('system.files.renamed', $module, 'system_file', (string) $fileId, [
                    'file_id' => $fileId,
                    'module_code' => $module,
                    'entity_id' => $entityId,
                    'usage' => $usage,
                    'display_name' => $displayName,
                    'caption' => $caption,
                ]));
            },
        );

        $updatedFile = $this->files->findForTarget($module, $entityId, $usage, $fileId);
        if ($updatedFile === null) {
            throw new \RuntimeException('Updated file was not found.');
        }

        return $updatedFile;
    }

    /**
     * Persists a complete and unambiguous ordering of an existing collection
     *
     * @param list<int> $fileIds
     */
    public function reorder(string $module, int $entityId, string $usage, array $fileIds): void
    {
        $current = $this->files->listForEntity($module, $entityId, $usage);
        $currentIds = array_map(static fn(array $file): int => (int) $file['id'], $current);
        sort($currentIds);
        $requestedIds = $fileIds;
        sort($requestedIds);
        if ($requestedIds !== $currentIds || count($fileIds) !== count(array_unique($fileIds))) {
            throw new \InvalidArgumentException('The complete target file collection is required for reorder.');
        }

        $actor = $this->actors->requireLocalUser();
        $this->events->execute(
            AuditActor::user($actor->id()),
            function (TransactionalEventCollector $events) use ($module, $entityId, $usage, $fileIds): void {
                $this->files->reorder($module, $entityId, $usage, $fileIds);
                $events->record(new DomainEvent('system.files.reordered', $module, 'system_file', (string) $entityId, [
                    'module_code' => $module,
                    'entity_id' => $entityId,
                    'usage' => $usage,
                    'file_ids' => $fileIds,
                ]));
            },
        );
    }

    /**
     * Removes the existing selection in one audited transaction and skips missing IDs
     *
     * @param list<int> $fileIds
     * @return int Number of files actually removed
     */
    public function removeManyForManagement(array $fileIds): int
    {
        $files = $this->files->findManyForManagement($fileIds);
        if ($files === []) {
            return 0;
        }

        $actor = $this->actors->requireLocalUser();

        return $this->events->execute(
            AuditActor::user($actor->id()),
            function (TransactionalEventCollector $events) use ($fileIds, $files): int {
                $changed = 0;
                foreach ($fileIds as $fileId) {
                    $file = $files[$fileId] ?? null;
                    if ($file === null) {
                        continue;
                    }

                    if (!$this->files->removeForManagement($fileId)) {
                        throw new \RuntimeException('File delete failed.');
                    }
                    $this->afterCommitDelete($file);
                    ++$changed;
                    $events->record($this->removedEvent($file, 'system.media'));
                }

                return $changed;
            },
        );
    }

    /**
     * Creates an allowlisted audit payload without file paths or contents
     *
     * @return array<string,int|string|null>
     */
    private function payload(
        int $fileId,
        string $module,
        int $entityId,
        string $usage,
        string $kind,
        ImageOriginalMetadata $metadata,
        string $sourceVersion,
        ?string $oldSourceVersion,
    ): array {
        $payload = [
            'file_id' => $fileId,
            'module_code' => $module,
            'entity_id' => $entityId,
            'usage' => $usage,
            'kind' => $kind,
            'original_filename' => $metadata->originalFilename(),
            'mime_type' => $metadata->format()->mimeType(),
            'file_size' => $metadata->size(),
            'source_version' => $sourceVersion,
        ];
        if ($oldSourceVersion !== null) {
            $payload['old_source_version'] = $oldSourceVersion;
        }

        return $payload;
    }

    /**
     * Returns the persisted source version when it belongs to the active identity
     *
     * @param array<string,mixed> $file
     */
    private function sourceVersion(array $file): ?string
    {
        return is_string($file['source_version'] ?? null) && $file['source_version'] !== ''
            ? $file['source_version']
            : null;
    }

    /**
     * Deletes variants and the original after metadata removal has committed
     *
     * @param array<string,mixed> $file
     */
    private function deleteOriginal(array $file): void
    {
        $storagePath = $file['storage_path'] ?? null;
        if (!is_string($storagePath)) {
            throw new \RuntimeException('File storage reference is invalid.');
        }

        if ($file['kind'] === 'file') {
            $this->filesystem->delete($this->storagePaths->resolveStoragePath($storagePath));

            return;
        }
        if ($file['kind'] !== 'image') {
            return;
        }

        $assetId = $file['asset_id'] ?? null;
        $sourceVersion = $file['source_version'] ?? null;
        if (!is_string($assetId) || $assetId === '' || !is_string($sourceVersion) || $sourceVersion === '' || $file['width'] === null || $file['height'] === null) {
            throw new \RuntimeException('Image file metadata is incomplete.');
        }

        try {
            $format = ImageFormat::fromMimeType((string) $file['mime_type']);
            $dimensions = new ImageDimensions((int) $file['width'], (int) $file['height']);
            $original = new ImageOriginalReference(
                relativePath: $storagePath,
                sourceVersion: $sourceVersion,
                format: $format,
                dimensions: $dimensions,
            );
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Image file metadata is invalid.', previous: $exception);
        }

        $this->deleteImageAsset(new ImageAsset($assetId, $original));
    }

    /**
     * Removes one immutable source version and its variants
     */
    private function deleteImageAsset(ImageAsset $asset): void
    {
        $this->variants->forget($asset);
        $this->filesystem->delete($this->paths->originalPath($asset));
    }

    /**
     * Removes metadata and schedules permanent physical cleanup after commit
     *
     * @param array<string,mixed> $file
     */
    private function removeOne(array $file, AuditActor $actor, string $moduleCode): void
    {
        $this->events->execute(
            $actor,
            function (TransactionalEventCollector $events) use ($file, $moduleCode): void {
                $fileId = (int) $file['id'];
                if (!$this->files->removeForManagement($fileId)) {
                    throw new \RuntimeException('File delete failed.');
                }
                $this->afterCommitDelete($file);
                $events->record($this->removedEvent($file, $moduleCode));
            },
        );
    }

    /**
     * Distinguishes a post-commit cleanup failure from a failed metadata bind
     *
     * @param array<string,mixed> $file
     */
    private function afterCommitDelete(array $file): void
    {
        $this->database->afterCommit(function () use ($file): void {
            try {
                $this->deleteOriginal($file);
            } catch (\Throwable $exception) {
                throw new AdminFilePhysicalCleanupException('Committed file removal cleanup failed.', previous: $exception);
            }
        });
    }

    /**
     * Converts a private Framework upload reference to an upload-root-relative storage key
     */
    private function storageKey(UploadedFile $uploaded): string
    {
        try {
            $storagePath = $this->storagePaths->storagePathFromStoredRelative($uploaded->storedRelativePath());
            $resolvedPath = $this->storagePaths->resolveStoragePath($storagePath);
        } catch (\InvalidArgumentException $exception) {
            throw new \RuntimeException('Finalized file storage reference is outside the upload root.', previous: $exception);
        }

        if ($resolvedPath !== $uploaded->storedPath()) {
            throw new \RuntimeException('Finalized file storage reference is outside the upload root.');
        }

        return $storagePath;
    }

    /**
     * Captures metadata before deletion for the shared file audit event
     *
     * @param array<string,mixed> $file
     */
    private function removedEvent(array $file, string $eventModule): DomainEvent
    {
        $fileId = (int) $file['id'];

        return new DomainEvent(
            'system.files.removed',
            $eventModule,
            'system_file',
            (string) $fileId,
            [
                'file_id' => $fileId,
                'module_code' => $file['module_code'],
                'entity_id' => $file['entity_id'],
                'usage' => $file['usage'],
                'kind' => $file['kind'],
                'original_filename' => $file['original_filename'],
                'mime_type' => $file['mime_type'],
                'file_size' => $file['file_size'],
                'source_version' => $this->sourceVersion($file),
                'removed' => true,
            ],
        );
    }
}
