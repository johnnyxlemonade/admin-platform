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
use LogicException;

/**
 * Collection of relative admin route registrars
 */
final class AdminRouteRegistrarRegistry
{
    /** @var array<string, AdminRouteRegistrarInterface> */
    private array $registrars = [];

    /**
     * Adds a capability registrar with a unique identifier
     */
    public function register(AdminRouteRegistrarInterface $registrar): void
    {
        if (isset($this->registrars[$registrar->id()])) {
            throw new LogicException(sprintf('Admin route registrar "%s" is already registered.', $registrar->id()));
        }

        $this->registrars[$registrar->id()] = $registrar;
    }

    /**
     * Registers the sorted relative routes into the prefixed router group
     */
    public function registerRoutes(Router $router): void
    {
        $registrars = $this->registrars;
        uasort($registrars, static function (AdminRouteRegistrarInterface $left, AdminRouteRegistrarInterface $right): int {
            $priority = $left->priority() <=> $right->priority();

            return $priority !== 0 ? $priority : strcmp($left->id(), $right->id());
        });

        foreach ($registrars as $registrar) {
            $registrar->registerRoutes($router);
        }
    }
}
