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

namespace Lemonade\Admin\Tests\Unit\Dashboard;

use InvalidArgumentException;
use Lemonade\Admin\Dashboard\DashboardWidgetAccess;
use PHPUnit\Framework\TestCase;

final class DashboardWidgetAccessTest extends TestCase
{
    public function testPermissionAccessCarriesItsPermission(): void
    {
        $access = DashboardWidgetAccess::permission('system.users.view');

        self::assertSame('system.users.view', $access->permissionCode());
    }

    public function testAuthenticatedAccessCarriesNoPermission(): void
    {
        $access = DashboardWidgetAccess::authenticated();

        self::assertNull($access->permissionCode());
    }

    public function testPermissionAccessRejectsAnEmptyPermission(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('require a permission');

        DashboardWidgetAccess::permission('');
    }
}
