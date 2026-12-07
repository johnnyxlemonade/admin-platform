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

namespace Lemonade\Admin\System\Roles\Models;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Framework\Database\Model;
use Lemonade\Framework\Database\QueryBuilder;

/**
 * Mediates the persistence of a role, a permission set, and a soft-delete projection
 */
final class RoleModel extends Model
{
    protected string $table = 'system_role';

    protected bool $useSoftDeletes = true;

    /**
     * Maps the DataGrid filter and sorting to roles, along with the number of users assigned to each role
     *
     * @return QueryPage<array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,deleted_at:string|null,user_count:int}>
     */
    public function listForDataGrid(DataGridQuery $query): QueryPage
    {
        $search = $query->search();
        $sorts = ['name' => 'r.name', 'code' => 'r.code'];
        $direction = $query->sortDirection() === 'desc' ? 'DESC' : 'ASC';
        /**
         * @var list<array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,deleted_at:string|null,user_count:int}> $rows
         */
        $rows = $this->filteredRoles($search, $query->filter('status'))
            ->select(['r.id', 'r.code', 'r.name', 'r.description', 'r.is_system', 'r.is_super_admin', 'r.deleted_at'])
            ->selectRaw('COUNT(ur.user_id) AS user_count')
            ->joinOn('system_user_role ur', 'ur.role_id', '=', 'r.id', 'LEFT')
            ->groupBy('r.id')
            ->orderBy($sorts[$query->sortKey()], $direction)
            ->orderBy('r.id', 'ASC')
            ->limit($query->pageSize(), ($query->page() - 1) * $query->pageSize())
            ->getArray();

        return new QueryPage($rows, $query->page(), $query->pageSize(), $this->filteredRoles($search, $query->filter('status'))->countAllResults());
    }

    /**
     * Loads the active role for viewing details or editing
     *
     * @return array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int}|null
     */
    public function findRole(int $id): ?array
    {
        /**
         * @var array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int}|null $role
         */
        $role = $this->query()->select(['id', 'code', 'name', 'description', 'is_system', 'is_super_admin'])->where('id', $id)->first();

        return $role;
    }

    /**
     * Loads the active role under a lock for concurrent authorization saving
     *
     * @return array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int}|null
     */
    public function findRoleForUpdate(int $id): ?array
    {
        /**
         * @var array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int}|null $role
         */
        $role = $this->query()->select(['id', 'code', 'name', 'description', 'is_system', 'is_super_admin'])->where('id', $id)->lockForUpdate()->first();

        return $role;
    }

    /**
     * Loads the role, including soft-deleted records, for restoration
     *
     * @return array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,deleted_at:string|null}|null
     */
    public function findRoleForRestore(int $id): ?array
    {
        /**
         * @var array{id:int,code:string,name:string,description:string|null,is_system:int,is_super_admin:int,deleted_at:string|null}|null $role
         */
        $role = $this->withDeleted()->query()->select(['id', 'code', 'name', 'description', 'is_system', 'is_super_admin', 'deleted_at'])->where('id', $id)->first();

        return $role;
    }

    /**
     * Verifies the uniqueness of business code, even for deleted roles
     */
    public function codeExists(string $code): bool
    {
        return $this->withDeleted()->query()->where('code', $code)->exists();
    }

    /**
     * Verifies uniqueness of the name outside of the currently being edited role
     */
    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $query = $this->withDeleted()->query()->where('name', $name);
        if ($exceptId !== null) {
            $query = $query->whereNotIn('id', [$exceptId]);
        }

        return $query->exists();
    }

    /**
     * Creates a custom role without system or root attributes
     */
    public function createRole(string $code, string $name, ?string $description): int
    {
        return (int) $this->insert(['code' => $code, 'name' => $name, 'description' => $description, 'is_system' => 0, 'is_super_admin' => 0]);
    }

    /**
     * Stores only editable role metadata
     */
    public function updateRole(int $id, string $name, ?string $description): void
    {
        $this->query()->where('id', $id)->set(['name' => $name, 'description' => $description])->update();
    }

    /**
     * Replaces the entire set of permissions with canonical codes within a service transaction
     *
     * @param list<string> $permissionCodes
     */
    public function replacePermissions(int $id, array $permissionCodes): void
    {
        $this->db->query(
            'DELETE assignments FROM system_role_permission assignments INNER JOIN system_permission permission ON permission.id = assignments.permission_id WHERE assignments.role_id = ? AND permission.deleted_at IS NULL',
            [$id],
        );
        if ($permissionCodes === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($permissionCodes), '?'));
        $this->db->query('INSERT INTO system_role_permission (role_id, permission_id) SELECT ?, id FROM system_permission WHERE code IN (' . $placeholders . ') AND deleted_at IS NULL', [$id, ...$permissionCodes]);
    }

    /**
     * Softly deletes a role
     */
    public function softDelete(int $id): bool
    {
        return $this->delete($id);
    }

    /**
     * Restores a role that was previously soft-deleted
     */
    public function restoreRole(int $id): bool
    {
        return $this->restore($id);
    }

    /**
     * Prepares the base query for active or deleted roles
     */
    private function filteredRoles(string $search, ?string $status): QueryBuilder
    {
        $query = $this->withDeleted()->query()->from('system_role r');
        $query = $status === 'deleted'
            ? $query->whereRaw('r.deleted_at IS NOT NULL')
            : $query->where('r.deleted_at', null);
        if ($search !== '') {
            $query = $query->whereRaw('(r.name LIKE ? OR r.code LIKE ?)', ['%' . $search . '%', '%' . $search . '%']);
        }

        return $query;
    }
}
