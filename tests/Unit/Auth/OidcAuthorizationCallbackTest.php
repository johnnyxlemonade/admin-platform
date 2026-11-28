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

namespace Lemonade\Admin\Tests\Unit\Auth;

use Lemonade\Admin\Auth\Oidc\OidcAuthorizationCallback;
use PHPUnit\Framework\TestCase;

final class OidcAuthorizationCallbackTest extends TestCase
{
    public function testItRepresentsAnAuthorizationError(): void
    {
        $callback = OidcAuthorizationCallback::fromQuery([
            'error' => 'access_denied',
            'state' => 'opaque-state',
        ]);

        self::assertTrue($callback->hasError());
        self::assertSame('access_denied', $callback->error());
        self::assertSame('opaque-state', $callback->state());
        self::assertNull($callback->code());
    }
}
