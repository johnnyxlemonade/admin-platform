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

namespace Lemonade\Admin\System\Audit;

use Lemonade\Admin\Modules\Manifest\ModuleManifestDefinition;

/**
 * Declares the system audit module for module discovery
 */
final class ModuleManifest extends ModuleManifestDefinition
{
    /**
     * Sets the identity, provider, and localized name of the system module
     */
    public function __construct()
    {
        parent::__construct('system.audit', AuditModuleProvider::class, 'audit.module.name');
    }
}
