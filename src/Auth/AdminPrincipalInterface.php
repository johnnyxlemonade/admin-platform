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
 * Defines the contract for authenticating or providing identity
 */
interface AdminPrincipalInterface
{
    /**
     * Returns or processes the actor identity value for identity verification
     */
    public function actorIdentity(): ActorIdentity;
}
