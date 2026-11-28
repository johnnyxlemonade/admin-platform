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
 * Aplikuje host base path na vsechny relativni Admin routy
 */
final readonly class AdminRoutePrefixRegistrar implements RouteRegistrarInterface
{
    /**
     * Nastavuje konfiguraci host cesty a registry Admin rout
     */
    public function __construct(
        private AdminRoutingConfiguration $routing,
        private AdminRouteRegistrarRegistry $registrars,
    ) {}

    /**
     * Vrati stabilni identifikator globalniho Admin transportu
     */
    public function id(): string
    {
        return 'admin.routes';
    }

    /**
     * Vrati prioritu pred public catch-all routami
     */
    public function priority(): int
    {
        return 100;
    }

    /**
     * Registruje vsechny Admin capability pod host base path
     */
    public function registerRoutes(Router $router): void
    {
        $router->group($this->routing->basePath, function (Router $router): void {
            $this->registrars->registerRoutes($router);
        });
    }
}
