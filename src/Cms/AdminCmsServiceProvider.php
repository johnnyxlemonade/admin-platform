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

namespace Lemonade\Admin\Cms;

use Lemonade\Admin\Cms\Routing\ComposerPublicModuleStateResolver;
use Lemonade\Admin\Cms\Routing\SystemPublicLocaleRegistry;
use Lemonade\Cms\Routing\Locale\PublicLocaleRegistryInterface;
use Lemonade\Cms\Routing\Module\PublicModuleStateResolverInterface;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Connects Composer module availability and locale capabilities with the CMS runtime ports
 */
final readonly class AdminCmsServiceProvider implements ServiceProviderInterface
{
    /**
     * Registers the Admin CMS runtime port implementation
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->transient(PublicLocaleRegistryInterface::class, SystemPublicLocaleRegistry::class);
        $container->transient(PublicModuleStateResolverInterface::class, ComposerPublicModuleStateResolver::class);
    }
}
