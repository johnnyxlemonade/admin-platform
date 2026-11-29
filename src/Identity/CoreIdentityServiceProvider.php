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

namespace Lemonade\Admin\Identity;

use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers the local actor policy and external identity bindings to users
 */
final readonly class CoreIdentityServiceProvider implements ServiceProviderInterface
{
    /**
     * Registers services for local and external application identities
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->scoped(LocalUserDirectory::class, LocalUserDirectory::class);
    }
}
