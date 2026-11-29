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

namespace Lemonade\Admin\Navigation;

use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminNavigationGroup;
use RuntimeException;

/**
 * Registers navigation groups based on their code
 */
final class AdminNavigationGroupRegistry
{
    /** @var array<string, AdminNavigationGroupDefinition> */
    private array $definitions = [];

    /**
     * Prepares the canonical navigation groups for the administration
     */
    public function __construct()
    {
        $this->definitions = [
            AdminNavigationGroup::Cms->value => new AdminNavigationGroupDefinition(
                code: AdminNavigationGroup::Cms->value,
                nameKey: 'admin.navigation.cms',
                order: 40,
                icon: AdminIcon::JournalText,
            ),
            AdminNavigationGroup::Content->value => new AdminNavigationGroupDefinition(
                code: AdminNavigationGroup::Content->value,
                nameKey: 'admin.navigation.content',
                order: 45,
                icon: AdminIcon::Boxes,
            ),
            AdminNavigationGroup::System->value => new AdminNavigationGroupDefinition(
                code: AdminNavigationGroup::System->value,
                nameKey: 'admin.navigation.system',
                order: 50,
                icon: AdminIcon::Gear,
            ),
            AdminNavigationGroup::Settings->value => new AdminNavigationGroupDefinition(
                code: AdminNavigationGroup::Settings->value,
                nameKey: 'admin.navigation.settings',
                order: 60,
                icon: AdminIcon::Sliders,
            ),
        ];
    }

    /**
     * Determines whether the group is registered
     */
    public function has(string $code): bool
    {
        return isset($this->definitions[$code]);
    }

    /**
     * Returns the definition of the registered navigation group
     */
    public function definition(string $code): AdminNavigationGroupDefinition
    {
        if (!$this->has($code)) {
            throw new RuntimeException(sprintf('Admin navigation group "%s" is not registered.', $code));
        }

        return $this->definitions[$code];
    }
}
