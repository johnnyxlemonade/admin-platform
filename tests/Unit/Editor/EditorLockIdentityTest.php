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

namespace Lemonade\Admin\Tests\Unit\Editor;

use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Editor\Lock\EditorLockIdentity;
use PHPUnit\Framework\TestCase;

final class EditorLockIdentityTest extends TestCase
{
    public function testLocalIdentityUsesCanonicalUserKey(): void
    {
        $identity = EditorLockIdentity::local(new AuthenticatedUser(42, 'local@example.test'));

        self::assertSame('user:42', $identity->key());
        self::assertSame(42, $identity->localUserId());
    }
}
