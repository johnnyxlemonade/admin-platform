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
 * Zpracovava overenou identitu uzivatele
 */
final readonly class LocalAdminPrincipal implements AdminPrincipalInterface
{
    /**
     * Nastavuje data potrebna pro overeni identity
     */
    public function __construct(private AuthenticatedUser $user) {}

    /**
     * Vraci overeneho uzivatele
     */
    public function user(): AuthenticatedUser
    {
        return $this->user;
    }

    /**
     * Vraci nebo zpracovava hodnotu actoridentity pro overeni identity
     */
    public function actorIdentity(): ActorIdentity
    {
        return ActorIdentity::local($this->user->id());
    }
}
