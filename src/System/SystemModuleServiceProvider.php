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

namespace Lemonade\Admin\System;

use Lemonade\Admin\AdminServiceProvider;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\DependentServiceProviderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Prepares the dependencies for the built-in system module
 */
final readonly class SystemModuleServiceProvider implements ServiceProviderInterface, DependentServiceProviderInterface
{
    /**
     * Specifies the registry required for system navigation groups
     *
     * @return list<class-string>
     */
    public static function requires(): array
    {
        return [AdminServiceProvider::class];
    }

    /**
     * Does not add runtime services outside of the module's declared dependencies
     */
    public function register(ContainerBuilderInterface $container): void {}
}
