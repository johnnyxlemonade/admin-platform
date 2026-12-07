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

namespace Lemonade\Admin\Authorization;

use Lemonade\Admin\Module\AdminModuleContributionLoader;
use Lemonade\Framework\Database\Database;

/**
 * Synchronizes the available permission catalog without automatic assignment
 */
final readonly class PermissionSyncService
{
    public function __construct(
        private PermissionCatalogRegistry $catalog,
        private Database $database,
        private AdminModuleContributionLoader $moduleContributions,
    ) {}

    /**
     * Writes new definitions and returns any existing, unavailable codes without deleting data
     */
    public function sync(): PermissionSyncReport
    {
        $this->moduleContributions->load();

        return $this->syncDefinitions($this->catalog->all(), true);
    }

    /**
     * Writes the explicit catalog entry in a transaction, without assigning any permissions
     *
     * @param list<PermissionDefinition> $definitions
     */
    public function syncDefinitions(array $definitions, bool $reportStale = false): PermissionSyncReport
    {
        $inserted = 0;
        $updated = 0;
        $unchanged = 0;
        $existing = [];
        foreach ($this->database->select('SELECT code,module_code,name_key,deleted_at FROM system_permission') as $row) {
            $existing[(string) $row['code']] = $row;
        }
        $defined = [];
        foreach ($definitions as $definition) {
            $defined[] = $definition->code();
            $row = $existing[$definition->code()] ?? null;
            if ($row === null) {
                $this->database->statement('INSERT INTO system_permission (code,module_code,name_key) VALUES (?,?,?)', [$definition->code(), $definition->moduleCode(), $definition->nameKey()]);
                $inserted++;
                continue;
            }
            if ($row['module_code'] !== $definition->moduleCode() || $row['name_key'] !== $definition->nameKey() || $row['deleted_at'] !== null) {
                $this->database->statement('UPDATE system_permission SET module_code=?,name_key=?,deleted_at=NULL WHERE code=?', [$definition->moduleCode(), $definition->nameKey(), $definition->code()]);
                $updated++;
                continue;
            }
            $unchanged++;
        }
        $stale = $reportStale ? array_values(array_diff(array_keys($existing), $defined)) : [];
        sort($stale);
        if ($stale !== []) {
            $placeholders = implode(', ', array_fill(0, count($stale), '?'));
            $this->database->statement(
                'UPDATE system_permission SET deleted_at = ? WHERE code IN (' . $placeholders . ') AND deleted_at IS NULL',
                [date('Y-m-d H:i:s'), ...$stale],
            );
        }

        return new PermissionSyncReport($inserted, $updated, $unchanged, $stale);
    }
}
