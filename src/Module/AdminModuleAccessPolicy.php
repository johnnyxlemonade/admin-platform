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

namespace Lemonade\Admin\Module;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Determines access to the administrative module
 */
final readonly class AdminModuleAccessPolicy
{
    /**
     * Configures the dependencies required for working with administrative modules
     */
    public function __construct(
        private AuthorizationService $authorization,
        private CurrentPrincipalProviderInterface $principals,
    ) {}

    /**
     * Determines whether the current administrator can open the module
     */
    public function canAccess(AdminModuleDefinitionInterface $module): bool
    {
        if (!$module->adminMetadata()->superAdminOnly()) {
            return true;
        }

        $principal = $this->principals->currentUser();

        return $principal !== null && $this->authorization->isSuperAdmin($principal);
    }
}
