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

namespace Lemonade\Admin\Modules;

use Lemonade\Admin\Modules\Catalog\ModuleCatalog;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers the Composer module application directory
 */
final readonly class CoreModuleServiceProvider implements ServiceProviderInterface
{
    /**
     * Writes the canonical Composer module catalog
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(ModuleCatalog::class, ModuleCatalog::class);
    }
}
