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

namespace Lemonade\Admin\Tests\Unit\System\Users;

use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\System\Users\Http\Controller\UsersProfileController;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the self-profile controller identity boundary
 */
final class UsersProfileControllerTest extends TestCase
{
    /**
     * Verifies the profile target is resolved only from the current session identity
     */
    public function testItResolvesProfileTargetOnlyFromCurrentSessionUser(): void
    {
        $principals = self::createStub(CurrentPrincipalProviderInterface::class);
        $principals->method('currentUser')->willReturn(new AuthenticatedUser(17, 'profile@example.test'));
        $controller = (new \ReflectionClass(UsersProfileController::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(UsersProfileController::class, 'currentUser'))->setValue($controller, $principals);
        $method = new \ReflectionMethod(UsersProfileController::class, 'currentUserId');

        self::assertSame(17, $method->invoke($controller));
    }
}
