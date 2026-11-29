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
 * Handles the authenticated user identity
 */
final readonly class LocalAdminPrincipal implements AdminPrincipalInterface
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(private AuthenticatedUser $user) {}

    /**
     * Returns the authenticated user
     */
    public function user(): AuthenticatedUser
    {
        return $this->user;
    }

    /**
     * Returns or processes the actor identity value for identity verification
     */
    public function actorIdentity(): ActorIdentity
    {
        return ActorIdentity::local($this->user->id());
    }
}
