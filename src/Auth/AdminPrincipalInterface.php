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

namespace Lemonade\Admin\Auth;

use Lemonade\Admin\Identity\ActorIdentity;

/**
 * Urcuje kontrakt pro overeni nebo poskytnuti identity
 */
interface AdminPrincipalInterface
{
    /**
     * Vraci nebo zpracovava hodnotu actoridentity pro overeni identity
     */
    public function actorIdentity(): ActorIdentity;
}
