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

namespace Lemonade\Admin\System\Users\Models;

use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Admin\System\Users\Editor\UserEditorInput;
use Lemonade\Framework\Database\Model;
use Lemonade\Framework\Database\QueryBuilder;
use RuntimeException;

/**
 * Mediates user persistence, their lifecycle, and DataGrid projection
 */
final class UserModel extends Model
{
    protected string $table = 'system_user';

    protected bool $useTimestamps = true;

    protected bool $useSoftDeletes = true;

    /**
     * @var list<string>
     */
    protected array $allowedFields = [
        'username',
        'first_name',
        'last_name',
        'email',
        'phone',
        'password_hash',
        'active',
        'version',
        'last_login_at',
    ];

    /**
     * Maps the data grid filter and sorting to users with a status and active roles
     *
     * @return QueryPage<array<string,mixed>>
     */
    public function listForDataGrid(DataGridQuery $query): QueryPage
    {
        $status = $query->filter('status');
        $total = $this->filteredUsers(
            $query->search(),
            $query->filter('role') ?? '',
            $status,
        )->countAllResults();

        $sorts = [
            'email' => 'u.email',
            'status' => 'u.active',
            'lastActivity' => 'u.last_login_at',
        ];
        $direction = $query->sortDirection() === 'desc' ? 'DESC' : 'ASC';
        $rows = $this->filteredUsers(
            $query->search(),
            $query->filter('role') ?? '',
            $status,
        )
            ->select(['u.id', 'u.email', 'u.active', 'u.deleted_at', 'u.last_login_at', 'u.updated_at'])
            ->selectRaw('GROUP_CONCAT(CASE WHEN r.deleted_at IS NULL THEN r.name END ORDER BY r.name SEPARATOR ", ") AS roles')
            ->selectRaw('MAX(CASE WHEN r.deleted_at IS NULL AND r.is_super_admin = 1 THEN 1 ELSE 0 END) AS is_super_admin')
            ->selectRaw('MAX(CASE WHEN totp.secret_ciphertext IS NOT NULL AND totp.enabled_at IS NOT NULL THEN 1 ELSE 0 END) AS mfa_active')
            ->joinOn('system_user_role ur', 'ur.user_id', '=', 'u.id', 'LEFT')
            ->joinOn('system_role r', 'r.id', '=', 'ur.role_id', 'LEFT')
            ->joinOn('system_user_totp totp', 'totp.user_id', '=', 'u.id', 'LEFT')
            ->groupBy('u.id')
            ->orderBy($sorts[$query->sortKey()], $direction)
            ->orderBy('u.id', 'ASC')
            ->limit($query->pageSize(), ($query->page() - 1) * $query->pageSize())
            ->getArray();

        return new QueryPage($rows, $query->page(), $query->pageSize(), $total);
    }

    /**
     * Loads the active user with the values required for the editor
     *
     * @return array<string,mixed>|null
     */
    public function findForEditor(int $id): ?array
    {
        return $this->query()
            ->select([
                'id',
                'first_name',
                'last_name',
                'email',
                'phone',
                'active',
                'version',
                'last_login_at',
                'updated_at',
                'created_at',
            ])
            ->where('id', $id)
            ->first();
    }

    /**
     * Loads the user, including the soft-deleted status, for restoration
     *
     * @return array<string,mixed>|null
     */
    public function findForRestore(int $id): ?array
    {
        return $this->withDeleted()->query()
            ->select(['id', 'first_name', 'last_name', 'email', 'active', 'deleted_at'])
            ->where('id', $id)
            ->first();
    }

    /**
     * Verifies the uniqueness of the email address, including among users who have been soft-deleted
     */
    public function emailAvailable(string $email, ?int $exceptId = null): bool
    {
        $query = $this->withDeleted()->query()->where('email', $email);
        if ($exceptId !== null) {
            $query = $query->whereRaw('id != ?', [$exceptId]);
        }

        return !$query->exists();
    }

    /**
     * Retrieves users by email, including deleted records, for the installer
     *
     * @return array{id:int,deleted_at:string|null}|null
     */
    public function findByEmailIncludingDeleted(string $email): ?array
    {
        /**
         * @var array{id:int,deleted_at:string|null}|null $user
         */
        $user = $this->withDeleted()
            ->query()
            ->select(['id', 'deleted_at'])
            ->where('email', $email)
            ->first();

        return $user;
    }

    /**
     * Counts active users for the dashboard widget
     */
    public function activeDashboardCount(): int
    {
        return $this->query()
            ->where('active', 1)
            ->countAllResults();
    }

    /**
     * Creates a local user with an initial state and credentials
     */
    public function createUser(
        string $firstName,
        string $lastName,
        string $email,
        ?string $phone,
        string $passwordHash,
        bool $active,
    ): int {
        $id = $this->insert([
            'username' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'password_hash' => $passwordHash,
            'active' => $active ? 1 : 0,
        ]);
        if (!is_int($id) && !is_string($id)) {
            throw new RuntimeException('User persistence did not return an identifier.');
        }

        return (int) $id;
    }

    /**
     * Saves editor data only when the optimistic lock version of the record matches
     */
    public function updateEditorVersioned(int $id, int $expectedVersion, UserEditorInput $input): bool
    {
        $updated = $this->query()
            ->where([
                'id' => $id,
                'version' => $expectedVersion,
            ])
            ->set([
                'username' => $input->email(),
                'first_name' => $input->firstName(),
                'last_name' => $input->lastName(),
                'email' => $input->email(),
                'phone' => $input->phone(),
                'active' => $input->active() ? 1 : 0,
                'version' => $expectedVersion + 1,
                'updated_at' => $this->now(),
            ])
            ->update();

        return $updated && $this->db->affected_rows() === 1;
    }

    /**
     * Stores the hash of the user's local password
     */
    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $this->query()
            ->where('id', $id)
            ->set([
                'password_hash' => $passwordHash,
                'updated_at' => $this->now(),
            ])
            ->update();
    }

    /**
     * Updates the user's active status and applies the optimistic lock version
     */
    public function updateActive(int $id, bool $active): void
    {
        $this->db->query(
            'UPDATE system_user SET active = ?, version = version + 1, updated_at = ? WHERE id = ?',
            [$active ? 1 : 0, $this->now(), $id],
        );
    }

    /**
     * Performs a soft delete on the user
     */
    public function softDelete(int $id): bool
    {
        return $this->delete($id);
    }

    /**
     * Restores a user from the canonical soft-deleted lifecycle state
     */
    public function restoreUser(int $id): bool
    {
        return $this->restore($id);
    }

    /**
     * Verifies the existence of another active user with a superadmin role
     */
    public function anotherActiveSuperAdminExists(int $excludedUserId): bool
    {
        return $this->withDeleted()->query()
            ->from('system_user u')
            ->joinOn('system_user_role ur', 'ur.user_id', '=', 'u.id')
            ->joinOn('system_role r', 'r.id', '=', 'ur.role_id')
            ->where('u.deleted_at', null)
            ->where('u.active', 1)
            ->where('r.deleted_at', null)
            ->where('r.is_super_admin', 1)
            ->whereRaw('u.id != ?', [$excludedUserId])
            ->exists();
    }

    /**
     * Counts active users with a superadmin role for grid presentation
     */
    public function activeSuperAdminCount(): int
    {
        return $this->withDeleted()->query()
            ->from('system_user u')
            ->joinOn('system_user_role ur', 'ur.user_id', '=', 'u.id')
            ->joinOn('system_role r', 'r.id', '=', 'ur.role_id')
            ->where('u.deleted_at', null)
            ->where('u.active', 1)
            ->where('r.deleted_at', null)
            ->where('r.is_super_admin', 1)
            ->countAllResults();
    }

    /**
     * Constructs a query limited by role, visibility status, and lifecycle state
     */
    private function filteredUsers(string $search, string $role, ?string $status): QueryBuilder
    {
        $query = $this->withDeleted()->query()->from('system_user u');
        if ($status === 'deleted') {
            $query = $query->whereRaw('u.deleted_at IS NOT NULL');
        } else {
            $query = $query->where('u.deleted_at', null);
        }
        if ($search !== '') {
            $query = $query->whereLike('u.email', $search);
        }
        if ($status === 'active') {
            $query = $query->where('u.active', 1);
        }
        if ($status === 'inactive') {
            $query = $query->where('u.active', 0);
        }
        if ($role !== '') {
            $query = $query->whereRaw(
                'EXISTS (SELECT 1 FROM system_user_role ur2 JOIN system_role r2 ON r2.id = ur2.role_id WHERE ur2.user_id = u.id AND r2.deleted_at IS NULL AND r2.code = ?)',
                [$role],
            );
        }

        return $query;
    }
}
