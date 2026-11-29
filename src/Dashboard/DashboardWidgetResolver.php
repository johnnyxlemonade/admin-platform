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
use Lemonade\Admin\Dashboard\Contract\DashboardWidgetProviderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use RuntimeException;

/**
 * Creates dashboard providers from the current request scope
 */
final class DashboardWidgetResolver
{
    /** @var array<string, DashboardWidgetRegistration>|null */
    private array|null $registrations = null;

    /**
     * Sets the root directory and the current scoped container
     */
    public function __construct(
        private readonly DashboardWidgetRegistry $registry,
        private readonly ContainerInterface $container,
    ) {}

    /**
     * Returns the registration of widgets based on the code
     */
    public function registration(string $widgetCode): DashboardWidgetRegistration|null
    {
        return $this->registrations()[$widgetCode] ?? null;
    }

    /**
     * Returns all registrations sorted according to the default layout
     *
     * @return list<DashboardWidgetRegistration>
     */
    public function all(): array
    {
        $registrations = array_values($this->registrations());
        usort(
            $registrations,
            static fn(DashboardWidgetRegistration $left, DashboardWidgetRegistration $right): int => [
                $left->definition()->layout()->defaultOrder(),
                $left->definition()->code(),
            ] <=> [
                $right->definition()->layout()->defaultOrder(),
                $right->definition()->code(),
            ],
        );

        return $registrations;
    }

    /**
     * Registers only within the current scope
     *
     * @return array<string, DashboardWidgetRegistration>
     */
    private function registrations(): array
    {
        if ($this->registrations !== null) {
            return $this->registrations;
        }

        $registrations = [];
        foreach ($this->registry->providerServiceIds() as $serviceId) {
            $provider = $this->container->get($serviceId);
            if (!$provider instanceof DashboardWidgetProviderInterface) {
                throw new RuntimeException(sprintf(
                    'Dashboard provider service "%s" must implement %s.',
                    $serviceId,
                    DashboardWidgetProviderInterface::class,
                ));
            }
            foreach ($provider->definitions() as $definition) {
                $code = $definition->code();
                if (isset($registrations[$code])) {
                    throw new InvalidArgumentException(sprintf('Dashboard widget "%s" is already registered.', $code));
                }
                $registrations[$code] = new DashboardWidgetRegistration($definition, $provider);
            }
        }

        return $this->registrations = $registrations;
    }
}
