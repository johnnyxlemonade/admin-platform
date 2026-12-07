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

use Lemonade\Framework\Database\Model;
use Lemonade\Framework\Database\QueryBuilder;

/**
 * Mediates the persistence of explicit allow and deny overrides for user permissions
 */
final class UserPermissionOverrideModel extends Model
{
    protected string $table = 'system_user_permission';

    /**
     * Loads stored explicit permission overrides based on the permission code
     *
     * @return array<string,string>
     */
    public function forUser(int $userId): array
    {
        $rows = $this->query()
            ->from('system_user_permission up')
            ->select(['p.code', 'up.effect'])
            ->joinOn('system_permission p', 'p.id', '=', 'up.permission_id')
            ->where('up.user_id', $userId)
            ->where('p.deleted_at', null)
            ->orderBy('p.code')
            ->getArray();
        $overrides = [];
        foreach ($rows as $row) {
            $overrides[(string) $row['code']] = (string) $row['effect'];
        }

        return $overrides;
    }

    /**
     * Replaces stored overrides with a new, normalized sparse state obtained from the service
     *
     * @param array<string,string> $overrides
     */
    public function replaceForUser(int $userId, array $overrides): void
    {
        $this->db->query(
            'DELETE overrides FROM system_user_permission overrides INNER JOIN system_permission permission ON permission.id = overrides.permission_id WHERE overrides.user_id = ? AND permission.deleted_at IS NULL',
            [$userId],
        );
        if ($overrides === []) {
            return;
        }

        $permissionRows = $this->permissionQuery()
            ->select(['id', 'code'])
            ->whereIn('code', array_keys($overrides))
            ->where('deleted_at', null)
            ->getArray();
        $permissionIds = [];
        foreach ($permissionRows as $permission) {
            $permissionIds[(string) $permission['code']] = (int) $permission['id'];
        }
        foreach ($overrides as $code => $effect) {
            $permissionId = $permissionIds[$code] ?? null;
            if ($permissionId === null) {
                continue;
            }
            $this->query()
                ->set([
                    'user_id' => $userId,
                    'permission_id' => $permissionId,
                    'effect' => $effect,
                ])
                ->insert();
        }
    }

    /**
     * Removes all permission overrides for a user when their role is changed
     */
    public function clearForUser(int $userId): void
    {
        $this->query()
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Returns a query over the canonical permission catalog for storing overrides
     */
    private function permissionQuery(): QueryBuilder
    {
        return $this->query()->from('system_permission');
    }
}
