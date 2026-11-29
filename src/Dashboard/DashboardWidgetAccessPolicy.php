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

namespace Lemonade\Admin\Dashboard;

use Lemonade\Admin\Authorization\AuthorizationService;

/**
 * Controls access to dashboard widgets
 */
final readonly class DashboardWidgetAccessPolicy
{
    /**
     * Configures access policies for dashboard widgets
     */
    public function __construct(
        private AuthorizationService $authorization,
    ) {}

    /**
     * Determines whether a user can view a registered widget
     */
    public function canView(DashboardWidgetDefinition $definition): bool
    {
        $permission = $definition->access()->permissionCode();
        if ($permission !== null) {
            return $this->authorization->hasPermission($permission);
        }

        return true;
    }
}
