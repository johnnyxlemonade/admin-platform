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

namespace Lemonade\Admin\Notification;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Admin\Notification\Contract\NotificationInboxRepositoryInterface;
use Lemonade\Admin\Notification\Http\Controller\NotificationController;
use Lemonade\Admin\Notification\Http\Controller\NotificationsController;
use Lemonade\Admin\Notification\Migrations\CreateNotifications;
use Lemonade\Admin\Notification\Models\NotificationModel;
use Lemonade\Admin\Notification\Routing\NotificationRouteRegistrar;
use Lemonade\Admin\Routing\AdminRouteRegistrarRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Database\Migration\MigrationRegistry;

/**
 * Registers administrative notifications and their HTTP interface
 */
final readonly class AdminNotificationServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface, BootableServiceProviderInterface
{
    /**
     * Defines the shared infrastructure required for personal notifications
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Registers the notification service, controllers, and route registrar
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->transient(
            NotificationInboxRepositoryInterface::class,
            NotificationModel::class,
        );
        $container->scoped(NotificationController::class, NotificationController::class);
        $container->scoped(NotificationsController::class, NotificationsController::class);
    }

    /**
     * Registers the notification route and the migration schema after container freeze
     */
    public function boot(ContainerInterface $container): void
    {
        $container->get(AdminRouteRegistrarRegistry::class)->register($container->get(NotificationRouteRegistrar::class));
        $container->get(MigrationRegistry::class)->register(CreateNotifications::class);
    }
}
