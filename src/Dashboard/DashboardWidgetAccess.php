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

use InvalidArgumentException;

/**
 * Configures access conditions for dashboard widgets
 */
final readonly class DashboardWidgetAccess
{
    /**
     * Creates an access model with optional permissions
     */
    private function __construct(
        private string|null $permission,
    ) {
        if ($this->permission === '') {
            throw new InvalidArgumentException('Permission-based dashboard widgets require a permission.');
        }
    }

    /**
     * Creates an access rule requiring specific permissions
     */
    public static function permission(string $permission): self
    {
        return new self($permission);
    }

    /**
     * Creates access for each logged-in user
     */
    public static function authenticated(): self
    {
        return new self(null);
    }

    /**
     * Returns the required permission if it is set
     */
    public function permissionCode(): string|null
    {
        return $this->permission;
    }
}
