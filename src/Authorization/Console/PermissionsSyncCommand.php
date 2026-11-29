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

namespace Lemonade\Admin\Authorization\Console;

use Lemonade\Admin\Authorization\PermissionSyncService;
use Lemonade\Framework\Cli\CommandInterface;

/**
 * Synchronizes the permission catalog declared by Admin modules
 */
final readonly class PermissionsSyncCommand implements CommandInterface
{
    /**
     * Accepts a service for synchronizing the permission catalog
     */
    public function __construct(private readonly PermissionSyncService $permissions) {}

    /**
     * Returns the immutable name of the synchronization command
     */
    public function name(): string
    {
        return 'permissions:sync';
    }

    /**
     * Describes synchronization of the catalog in the CLI help
     */
    public function description(): string
    {
        return 'Synchronizes module permission catalogs.';
    }

    /**
     * Synchronizes the catalog and displays the results of individual changes
     */
    public function run(array $args): int
    {
        unset($args);
        $report = $this->permissions->sync();
        fwrite(STDOUT, sprintf("inserted=%d updated=%d unchanged=%d stale=%d\n", $report->inserted(), $report->updated(), $report->unchanged(), count($report->stale())));
        return 0;
    }
}
