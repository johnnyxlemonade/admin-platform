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

namespace Lemonade\Admin\Tests\Unit\Cms;

use Lemonade\Admin\Cms\AdminCmsServiceProvider;
use Lemonade\Cms\Routing\Locale\PublicLocaleRegistryInterface;
use Lemonade\Cms\Routing\Module\PublicModuleStateResolverInterface;
use Lemonade\Framework\Container\Container;
use PHPUnit\Framework\TestCase;

final class AdminCmsServiceProviderTest extends TestCase
{
    public function testItBindsAdminAdaptersToCmsRuntimePorts(): void
    {
        $container = new Container();

        (new AdminCmsServiceProvider())->register($container);

        self::assertTrue($container->isBound(PublicLocaleRegistryInterface::class));
        self::assertTrue($container->isBound(PublicModuleStateResolverInterface::class));
    }
}
