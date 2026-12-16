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

namespace Lemonade\Admin\Presentation\Models;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Admin\File\FileMetadata;
use Lemonade\Admin\File\FileReadModel;
use Lemonade\Admin\Presentation\MediaCategory;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Database\DatabaseResultInterface;
use Lemonade\Framework\Database\Model;
use Lemonade\Image\ImageOriginalMetadata;
use RuntimeException;

/**
 * Stores the canonical metadata for a file associated with a record and its usage by administrators
 */
final class AdminFileModel extends Model
{
    protected string $table = 'system_file';

    protected bool $useTimestamps = true;

    /**
     * @var list<string>
     */
    protected array $allowedFields = [
        'module_code',
        'entity_id',
        'usage',
        'kind',
        'media_category',
        'asset_id',
        'source_version',
        'storage_path',
        'original_filename',
        'display_name',
        'caption',
        'extension',
        'mime_type',
        'file_size',
        'width',
        'height',
        'sort_order',
    ];

    /**
     * Sets up the file model and the shared read-only file layer
     */
    public function __construct(
        DatabaseDriverInterface $database,
        private readonly FileReadModel $readModel,
    ) {
        parent::__construct($database);
    }

    /**
     * Serializes a single collection even before the first file is created
     *
     * @template T
     * @param callable():T $mutation
     * @return T
     */
    public function withSingleTargetLock(string $module, int $entityId, string $usage, callable $mutation): mixed
    {
        $key = hash('sha256', $module . ':' . $entityId . ':' . $usage);

        return $this->withNamedLock($key, $mutation, 'Single file collection is busy.');
    }

    /**
     * Serializes idempotent binding of one finalized upload result
     *
     * @template T
     * @param callable():T $mutation
     * @return T
     */
    public function withStoragePathLock(string $storagePath, callable $mutation): mixed
    {
        return $this->withNamedLock(
            hash('sha256', 'storage:' . $storagePath),
            $mutation,
            'Finalized upload binding is busy.',
        );
    }

    /**
     * @template T
     * @param callable():T $mutation
     * @return T
     */
    private function withNamedLock(string $key, callable $mutation, string $message): mixed
    {
        $result = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', [$key]);
        if (!$result instanceof DatabaseResultInterface || (int) ($result->row_array()['acquired'] ?? 0) !== 1) {
            throw new RuntimeException($message);
        }
        try {
            return $mutation();
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }

    /**
     * Loads the file page for central management without looking up owners or storage
     *
     * @return QueryPage<array<string,mixed>>
     */
    public function listForManagement(DataGridQuery $query): QueryPage
    {
        $type = $query->filter('type');
        $module = $query->filter('module');
        $filtered = $this->managementQuery($query->search(), $type, $module);
        $total = $filtered->countAllResults();
        $sorts = [
            'size' => 'f.file_size',
            'createdAt' => 'f.created_at',
            'module' => 'f.module_code',
        ];
        $direction = $query->sortDirection() === 'desc' ? 'DESC' : 'ASC';
        $itemsQuery = $this->managementQuery($query->search(), $type, $module)
            ->select(['f.id', 'f.module_code', 'f.entity_id', 'f.usage', 'f.kind', 'f.media_category', 'f.original_filename', 'f.display_name', 'f.caption', 'f.extension', 'f.mime_type', 'f.file_size', 'f.width', 'f.height', 'f.created_at'])
            ->when(
                $query->sortKey() === 'name',
                static fn($builder) => $builder
                    ->selectRaw('COALESCE(f.display_name, f.original_filename) AS management_sort_name')
                    ->orderBy('management_sort_name', $direction),
            )
            ->when(
                $query->sortKey() === 'kind',
                static fn($builder) => $builder
                    ->orderBy('f.media_category', $direction),
            )
            ->when(
                array_key_exists($query->sortKey(), $sorts),
                static fn($builder) => $builder->orderBy($sorts[$query->sortKey()], $direction),
            );
        $items = $itemsQuery
            ->orderBy('f.id', 'ASC')
            ->limit($query->pageSize(), ($query->page() - 1) * $query->pageSize())
            ->getArray();

        return new QueryPage($items, $query->page(), $query->pageSize(), $total);
    }

    /**
     * Loads an existing file for central mutation management
     *
     * @return array<string,mixed>|null
     */
    public function findForManagement(int $id): ?array
    {
        return $this->readModel->findFile($id)?->toArray();
    }

    /**
     * Retrieves lifecycle metadata for selected files in a single query for bulk modification
     *
     * @param list<int> $ids
     * @return array<int,array<string,mixed>>
     */
    public function findManyForManagement(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->query()
            ->whereIn('id', $ids)
            ->getArray();
        $files = [];
        foreach ($rows as $row) {
            $files[(int) $row['id']] = $row;
        }

        return $files;
    }

    /**
     * Loads existing modules and filter usage with a single database query
     *
     * @return list<array{module_code:string,usage:string}>
     */
    public function managementFilterValues(): array
    {
        /** @var list<array{module_code:string,usage:string}> $values */
        $values = $this->query()
            ->select(['module_code', 'usage'])
            ->groupBy('module_code')
            ->groupBy('usage')
            ->orderBy('module_code', 'ASC')
            ->orderBy('usage', 'ASC')
            ->getArray();

        return $values;
    }

    /**
     * Physically removes file metadata after the successful deletion of its canonical original
     */
    public function removeForManagement(int $id): bool
    {
        return $this->delete($id);
    }

    /**
     * Finds the most recent active file identity for a single slot based on the module, owner, and usage
     *
     * @return array<string,mixed>|null
     */
    public function findForEntity(string $module, int $entityId, string $usage): ?array
    {
        $file = $this->readModel->findForEntity($module, $entityId, $usage);

        return $file?->toArray();
    }

    /**
     * Finds the active image identity for a single-slot configuration without affecting future document usage
     *
     * @return array<string, mixed>|null
     */
    public function findActiveImageForEntity(string $module, int $entityId, string $usage): ?array
    {
        return $this->readModel->findForEntity($module, $entityId, $usage, 'image')?->toArray();
    }

    /**
     * Switches the active image source to a new asset from the framework and an immutable source version
     */
    public function updateImageSource(
        int $id,
        string $assetId,
        string $sourceVersion,
        string $storagePath,
        \Lemonade\Image\ImageOriginalMetadata $metadata,
    ): void {
        $this->update($id, [
            'kind' => 'image',
            'storage_path' => $storagePath,
            'asset_id' => $assetId,
            'source_version' => $sourceVersion,
            'original_filename' => $metadata->originalFilename(),
            'extension' => $metadata->format()->extension(),
            'mime_type' => $metadata->format()->mimeType(),
            'media_category' => MediaCategory::classify($metadata->format()->mimeType())->value,
            'file_size' => $metadata->size(),
            'width' => $metadata->width(),
            'height' => $metadata->height(),
        ]);
    }

    /**
     * Finds a persisted original by its authoritative upload-root-relative storage key
     *
     * @return array<string,mixed>|null
     */
    public function findByStoragePath(string $storagePath): ?array
    {
        $row = $this->query()->where('storage_path', $storagePath)->first();

        return $row === null ? null : $row;
    }

    /**
     * Returns the most recent active file identities for single slots using a single database query
     *
     * @param list<int> $entityIds
     * @return array<int, array{id:int,module_code:string,entity_id:int,usage:string,kind:string,original_filename:string,display_name:string|null,caption:string|null,extension:string,mime_type:string,file_size:int,width:int|null,height:int|null}>
     */
    public function findForEntities(string $module, array $entityIds, string $usage): array
    {
        $files = [];
        foreach ($this->readModel->findForEntities($module, $entityIds, $usage, 'image') as $entityId => $file) {
            $files[$entityId] = $file->toArray();
        }

        return $files;
    }

    /**
     * Creates a stable file identity before storing the original
     */
    public function createIdentity(string $module, int $entityId, string $usage, string $kind): int
    {
        $id = $this->insert([
            'module_code' => $module,
            'entity_id' => $entityId,
            'usage' => $usage,
            'kind' => $kind,
            'media_category' => MediaCategory::Other->value,
            'storage_path' => null,
            'original_filename' => '',
            'display_name' => null,
            'caption' => null,
            'extension' => '',
            'mime_type' => '',
            'file_size' => 0,
            'width' => null,
            'height' => null,
            'sort_order' => $this->nextSortOrder($module, $entityId, $usage),
        ]);
        if (!is_int($id) && !is_string($id)) {
            throw new RuntimeException('File persistence did not return an identifier.');
        }

        return (int) $id;
    }

    /**
     * Creates a persisted generic file after the framework has been finalized
     */
    public function createFile(string $module, int $entityId, string $usage, string $originalFilename, string $extension, string $mimeType, int $fileSize, string $storagePath): int
    {
        return (int) $this->insert([
            'module_code' => $module,
            'entity_id' => $entityId,
            'usage' => $usage,
            'kind' => 'file',
            'storage_path' => $storagePath,
            'original_filename' => $originalFilename,
            'display_name' => null,
            'caption' => null,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'media_category' => MediaCategory::classify($mimeType)->value,
            'file_size' => $fileSize,
            'width' => null,
            'height' => null,
            'sort_order' => $this->nextSortOrder($module, $entityId, $usage),
        ]);
    }

    /**
     * Replaces the metadata and canonical storage reference of an existing generic single-slot
     */
    public function updateFile(int $id, string $originalFilename, string $extension, string $mimeType, int $fileSize, string $storagePath): void
    {
        $this->update($id, [
            'kind' => 'file',
            'asset_id' => null,
            'source_version' => null,
            'storage_path' => $storagePath,
            'original_filename' => $originalFilename,
            'display_name' => null,
            'caption' => null,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'media_category' => MediaCategory::classify($mimeType)->value,
            'file_size' => $fileSize,
            'width' => null,
            'height' => null,
        ]);
    }

    /**
     * Loads files belonging to a specific user, sorted in canonical order
     *
     * @return list<array<string,mixed>>
     */
    public function listForEntity(string $module, int $entityId, string $usage): array
    {
        return $this->legacyFiles($this->readModel->listForEntity($module, $entityId, $usage));
    }

    /**
     * Loads file presentation metadata for multiple usages belonging to one owner in a single query
     *
     * @param list<string> $usages
     * @return list<array<string,mixed>>
     */
    public function listForEntityUsages(string $module, int $entityId, array $usages): array
    {
        return $this->legacyFiles($this->readModel->listForEntityUsages($module, $entityId, $usages));
    }

    /**
     * Verifies whether the file belongs to a specific target
     *
     * @return array<string,mixed>|null
     */
    public function findForTarget(string $module, int $entityId, string $usage, int $fileId): ?array
    {
        return $this->readModel->findForTarget($module, $entityId, $usage, $fileId)?->toArray();
    }

    /**
     * Saves only the presentation name for a specific file identity without modifying the original
     */
    public function rename(int $fileId, string $displayName): void
    {
        $this->update($fileId, ['display_name' => $displayName]);
    }

    /**
     * Saves the entire deterministic order of the validated collection
     *
     * @param list<int> $fileIds
     */
    public function reorder(string $module, int $entityId, string $usage, array $fileIds): void
    {
        foreach ($fileIds as $sortOrder => $fileId) {
            $this->query()->where('id', $fileId)->where('module_code', $module)->where('entity_id', $entityId)->where('usage', $usage)->set(['sort_order' => $sortOrder])->update();
        }
    }

    /**
     * Calculates the next position in the collection
     */
    private function nextSortOrder(string $module, int $entityId, string $usage): int
    {
        $row = $this->query()->selectRaw('COALESCE(MAX(sort_order), -1) AS max_sort_order')->where('module_code', $module)->where('entity_id', $entityId)->where('usage', $usage)->first();

        return (int) ($row['max_sort_order'] ?? -1) + 1;
    }

    /**
     * Updates the metadata of the original file while maintaining a stable file identity
     */
    public function updateMetadata(int $id, ImageOriginalMetadata $metadata): void
    {
        $this->update($id, [
            'original_filename' => $metadata->originalFilename(),
            'extension' => $metadata->format()->extension(),
            'mime_type' => $metadata->format()->mimeType(),
            'media_category' => MediaCategory::classify($metadata->format()->mimeType())->value,
            'file_size' => $metadata->size(),
            'width' => $metadata->width(),
            'height' => $metadata->height(),
        ]);
    }

    /**
     * Stores an optional presentation name and description without modifying the storage identity or cache variant
     */
    public function updatePresentation(int $id, ?string $displayName, ?string $caption): void
    {
        $this->update($id, [
            'display_name' => $displayName,
            'caption' => $caption,
        ]);
    }

    /**
     * Soft deletion marks file metadata while retaining the original file in storage
     */
    public function remove(int $id): void
    {
        $this->delete($id);
    }

    /**
     * Converts the typed read contract to a backward-compatible Admin model field
     *
     * @param list<FileMetadata> $files
     * @return list<array<string,mixed>>
     */
    private function legacyFiles(array $files): array
    {
        return array_map(
            static fn(FileMetadata $file): array => $file->toArray(),
            $files,
        );
    }

    /**
     * Constructs an allowlist-based management query over the file database catalog
     */
    private function managementQuery(string $search, ?string $type, ?string $module): \Lemonade\Framework\Database\QueryBuilder
    {
        $query = $this->query()->from('system_file f');
        $category = MediaCategory::tryFrom((string) $type);
        if ($category !== null) {
            $query = $query->where('f.media_category', $category->value);
        }
        if ($module !== null && $module !== '') {
            $query = $query->where('f.module_code', $module);
        }
        if ($search !== '') {
            $query = $query->whereRaw('(f.display_name LIKE ? OR f.original_filename LIKE ?)', ['%' . $search . '%', '%' . $search . '%']);
        }

        return $query;
    }
}
