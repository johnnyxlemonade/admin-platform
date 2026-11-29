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

namespace Lemonade\Admin\Module\Contract;

use Lemonade\Admin\Audit\AuditEventDefinition;
use Lemonade\Admin\Authorization\PermissionDefinition;
use Lemonade\Admin\Module\AdminModuleMetadata;

/**
 * Defines the contract for an administrative module
 */
interface AdminModuleDefinitionInterface
{
    /**
     * Returns a stable code for the administrative module
     */
    public function code(): string;

    /**
     * Returns navigation and routing metadata for the module
     */
    public function adminMetadata(): AdminModuleMetadata;

    /**
     * Returns the permissions defined by the module
     *
     * @return list<PermissionDefinition>
     */
    public function permissionDefinitions(): array;

    /**
     * Returns the audit events owned by the module
     *
     * @return list<AuditEventDefinition>
     */
    public function auditEventDefinitions(): array;
}
