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

namespace Lemonade\Admin\Tests\Unit\Dashboard;

use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;
use Lemonade\Admin\Dashboard\DashboardWidgetAccess;
use Lemonade\Admin\Dashboard\DashboardWidgetContent;
use Lemonade\Admin\Dashboard\DashboardWidgetContext;
use Lemonade\Admin\Dashboard\DashboardWidgetDefinition;
use Lemonade\Admin\Dashboard\DashboardWidgetLayout;
use Lemonade\Admin\Dashboard\DashboardWidgetPresentation;
use Lemonade\Admin\Dashboard\DashboardWidgetRegistry;
use Lemonade\Admin\Dashboard\DashboardWidgetResolver;
use Lemonade\Admin\Dashboard\DashboardWidgetSize;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ScopeKind;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the dashboard provider catalog is root-safe
 */
final class DashboardWidgetRegistryTest extends TestCase
{
    /**
     * Verifies the registration of service IDs without runtime instances and duplicates
     */
    public function testRegistryKeepsOnlyUniqueProviderServiceIds(): void
    {
        $registry = new DashboardWidgetRegistry();
        $registry->registerProvider('dashboard.users');
        $registry->registerProvider('dashboard.audit');
        $registry->registerProvider('dashboard.users');

        self::assertSame(['dashboard.users', 'dashboard.audit'], $registry->providerServiceIds());
    }

    /**
     * Verifies the instantiation of widget providers based on the authorization status of the current request
     */
    public function testResolverUsesCurrentRequestProviderGraph(): void
    {
        $registry = new DashboardWidgetRegistry();
        $registry->registerProvider(ScopedDashboardProviderStub::class);
        $container = new Container();
        $container->instance(DashboardWidgetRegistry::class, $registry);
        $container->scoped(DashboardWidgetResolver::class, DashboardWidgetResolver::class);
        $container->freeze();

        $firstScope = $container->beginScope(ScopeKind::Request);
        $secondScope = $container->beginScope(ScopeKind::Request);
        $firstProvider = $firstScope->get(DashboardWidgetResolver::class)->registration('test.module.widget')?->provider();
        $secondProvider = $secondScope->get(DashboardWidgetResolver::class)->registration('test.module.widget')?->provider();

        self::assertInstanceOf(ScopedDashboardProviderStub::class, $firstProvider);
        self::assertInstanceOf(ScopedDashboardProviderStub::class, $secondProvider);
        self::assertNotSame($firstProvider, $secondProvider);
        self::assertNotSame($firstProvider->authorization, $secondProvider->authorization);
        self::assertSame([ScopedDashboardProviderStub::class], $registry->providerServiceIds());

        $firstScope->close();
        $secondScope->close();
    }
}

/**
 * Represents the authorization status of a dashboard request
 */
final class DashboardAuthorizationMarker {}

/**
 * Provides a widget that depends on the authorization status of the current request
 */
final readonly class ScopedDashboardProviderStub implements DashboardWidgetProviderInterface
{
    public function __construct(public DashboardAuthorizationMarker $authorization) {}

    public function definitions(): iterable
    {
        yield new DashboardWidgetDefinition(
            code: 'test.module.widget',
            moduleCode: 'test.module',
            presentation: new DashboardWidgetPresentation('test', 'test.title', null, AdminIcon::People, 'test::widget'),
            layout: new DashboardWidgetLayout(10, DashboardWidgetSize::Small, [DashboardWidgetSize::Small]),
            access: DashboardWidgetAccess::permission('test.view'),
        );
    }

    public function load(DashboardWidgetContext $context, DashboardWidgetDefinition $definition): DashboardWidgetContent
    {
        return DashboardWidgetContent::empty();
    }
}
