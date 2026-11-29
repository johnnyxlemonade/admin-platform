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

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRegistry;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Framework\Localization\TranslatorInterface;

/**
 * Assembles available navigation items for the administration
 */
final readonly class AdminNavigation
{
    /**
     * Sets the values required for displaying the navigation
     */
    public function __construct(
        private AuthorizationService $authorization,
        private AdminModuleRegistry $adminModules,
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $access,
        private AdminNavigationGroupRegistry $groups,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Returns the sorted and authorized navigation items
     * @return list<AdminNavigationEntryInterface>
     */
    public function items(): array
    {
        /** @var list<AdminNavigationItem> $standalone */
        $standalone = [
            new AdminNavigationItem(
                key: 'standalone:dashboard',
                order: 0,
                label: $this->translator->get('admin.navigation.dashboard'),
                labelKey: 'admin.navigation.dashboard',
                route: 'admin.dashboard',
                routeParameters: [],
                routePrefix: false,
                icon: AdminIcon::HouseDoor,
                moduleCode: null,
            ),
            new AdminNavigationItem(
                key: 'standalone:notifications',
                order: 5,
                label: $this->translator->get('admin.notifications.title'),
                labelKey: 'admin.notifications.title',
                route: 'admin.notifications',
                routeParameters: [],
                routePrefix: false,
                icon: AdminIcon::Bell,
                moduleCode: null,
            ),
        ];
        /** @var array<string, list<AdminNavigationItem>> $grouped */
        $grouped = [];

        foreach ($this->adminModules->all() as $definition) {
            $moduleCode = $definition->code();
            $metadata = $definition->adminMetadata();
            $permission = $metadata->navigationPermission();
            if (!$metadata->navigationVisible()
                || !$this->access->canAccess($definition)
                || ($permission !== null && !$this->authorization->hasPermission($permission))) {
                continue;
            }

            $item = new AdminNavigationItem(
                key: 'module:' . $moduleCode,
                order: $metadata->navigationOrder(),
                label: $metadata->name() ?? $this->translator->get($metadata->nameKey()),
                labelKey: $metadata->name() === null ? $metadata->nameKey() : null,
                route: $this->routes->managementRouteNameForMetadata($metadata, 'index'),
                routeParameters: ['module' => $metadata->routeSegment()],
                routePrefix: false,
                icon: $metadata->icon(),
                moduleCode: $moduleCode,
                moduleNavigationGroup: $metadata->navigationGroup(),
                moduleRouteSegment: $metadata->routeSegment(),
            );
            $grouped[$metadata->navigationGroup()->value][] = $item;
        }

        usort($standalone, static fn(AdminNavigationItem $left, AdminNavigationItem $right): int => [$left->order(), $left->key()] <=> [$right->order(), $right->key()]);

        /** @var list<AdminNavigationEntryInterface> $entries */
        $entries = [];
        foreach ($standalone as $item) {
            $entries[] = $item;
        }
        foreach ($grouped as $groupCode => $items) {
            usort($items, static fn(AdminNavigationItem $left, AdminNavigationItem $right): int => [$left->order(), $left->moduleCode()] <=> [$right->order(), $right->moduleCode()]);
            $definition = $this->groups->definition($groupCode);
            $entries[] = new AdminNavigationGroup(
                key: 'group:' . $definition->code(),
                order: $definition->order(),
                code: $definition->code(),
                label: $this->translator->get($definition->nameKey()),
                labelKey: $definition->nameKey(),
                icon: $definition->icon(),
                items: $items,
            );
        }

        usort($entries, static fn(AdminNavigationEntryInterface $left, AdminNavigationEntryInterface $right): int => [$left->order(), $left->key()] <=> [$right->order(), $right->key()]);

        return $entries;
    }
}
