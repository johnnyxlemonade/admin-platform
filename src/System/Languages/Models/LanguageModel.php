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

namespace Lemonade\Admin\System\Languages\Models;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Framework\Database\Model;
use Lemonade\Framework\Database\QueryBuilder;

/**
 * Mediates language persistence and projection for the DataGrid
 */
final class LanguageModel extends Model
{
    protected string $table = 'system_language';

    protected bool $useTimestamps = true;

    /**
     * @var list<string>
     */
    protected array $allowedFields = ['code', 'name', 'enabled', 'is_default', 'sort_order'];

    /**
     * Maps the DataGrid query to language search, filter state, and stable sorting
     *
     * @return QueryPage<array{id:int,code:string,name:string,enabled:int,is_default:int,sort_order:int}>
     */
    public function listForDataGrid(DataGridQuery $query): QueryPage
    {
        $filtered = $this->filtered($query->search(), $query->filter('status'));
        $sorts = ['name' => 'name', 'code' => 'code', 'default' => 'is_default', 'status' => 'enabled', 'sortOrder' => 'sort_order'];
        $direction = $query->sortDirection() === 'desc' ? 'DESC' : 'ASC';
        /**
         * @var list<array{id:int,code:string,name:string,enabled:int,is_default:int,sort_order:int}> $data
         */
        $data = $filtered
            ->select(['id', 'code', 'name', 'enabled', 'is_default', 'sort_order'])
            ->orderBy($sorts[$query->sortKey()], $direction)
            ->orderBy('code', 'ASC')
            ->limit($query->pageSize(), ($query->page() - 1) * $query->pageSize())
            ->getArray();

        return new QueryPage($data, $query->page(), $query->pageSize(), $this->filtered($query->search(), $query->filter('status'))->countAllResults());
    }

    /**
     * Loads the detailed read model based on the internal identifier
     */
    public function findLanguage(int $id): ?LanguageRecord
    {
        /**
         * @var array<string, mixed>|null $language
         */
        $language = $this->query()
            ->select(['id', 'code', 'name', 'enabled', 'is_default', 'sort_order'])
            ->where('id', $id)
            ->first();

        return $language === null ? null : LanguageRecord::fromRow($language);
    }

    /**
     * Verifies the availability of the business key code before creating the language
     */
    public function codeExists(string $code): bool
    {
        return $this->query()
            ->whereRaw('LOWER(code) = ?', [self::normalizeCode($code)])
            ->exists();
    }

    /**
     * Normalizes the language code according to the canonical locale contract
     */
    public static function normalizeCode(string $code): string
    {
        return strtolower(trim($code));
    }

    /**
     * Creates a language without a default schema, which defines independent service operations
     */
    public function createLanguage(string $code, string $name, bool $enabled, int $sortOrder): int
    {
        return (int) $this->insert(['code' => $code, 'name' => $name, 'enabled' => $enabled ? 1 : 0, 'is_default' => 0, 'sort_order' => $sortOrder]);
    }

    public function updateLanguage(int $id, string $name, int $sortOrder): void
    {
        $this->update($id, ['name' => $name, 'sort_order' => $sortOrder]);
    }

    public function updateEnabled(int $id, bool $enabled): void
    {
        $this->update($id, ['enabled' => $enabled ? 1 : 0]);
    }

    /**
     * Removes all previously defined default settings before setting a new default
     */
    public function clearDefaults(): void
    {
        $this->query()->where('is_default', 1)->set(['is_default' => 0, 'updated_at' => date('Y-m-d H:i:s')])->update();
    }

    /**
     * Sets default attributes for the selected record within a service transaction
     */
    public function setDefault(int $id): void
    {
        $this->update($id, ['is_default' => 1]);
    }

    /**
     * Counts enabled records marked as default for domain invariant validation
     */
    public function enabledDefaultCount(): int
    {
        return $this->query()->where('enabled', 1)->where('is_default', 1)->countAllResults();
    }

    /**
     * Limits queries for status and text search in the name or business key
     */
    private function filtered(string $search, ?string $status): QueryBuilder
    {
        $query = $this->query();
        if ($status === 'enabled') {
            $query = $query->where('enabled', 1);
        } elseif ($status === 'disabled') {
            $query = $query->where('enabled', 0);
        }
        if ($search !== '') {
            $query = $query->whereRaw('(name LIKE ? OR code LIKE ?)', ['%' . $search . '%', '%' . $search . '%']);
        }

        return $query;
    }
}
