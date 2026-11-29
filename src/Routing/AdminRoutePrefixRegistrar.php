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

namespace Lemonade\Admin\Routing;

use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\RouteRegistrarInterface;

/**
 * Applies the host base path to all relative Admin routes
 */
final readonly class AdminRoutePrefixRegistrar implements RouteRegistrarInterface
{
    /**
     * Sets the configuration for the admin route and the Admin route registry
     */
    public function __construct(
        private AdminRoutingConfiguration $routing,
        private AdminRouteRegistrarRegistry $registrars,
    ) {}

    /**
     * Returns a stable identifier for the global Admin transport
     */
    public function id(): string
    {
        return 'admin.routes';
    }

    /**
     * Returns the priority before public catch-all routes
     */
    public function priority(): int
    {
        return 100;
    }

    /**
     * Registers all Admin capabilities under the base path
     */
    public function registerRoutes(Router $router): void
    {
        $router->group($this->routing->basePath, function (Router $router): void {
            $this->registrars->registerRoutes($router);
        });
    }
}
