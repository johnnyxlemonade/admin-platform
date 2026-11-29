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

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;

final readonly class LocalActorGuard
{
    public function __construct(private readonly CurrentPrincipalProviderInterface $principals) {}

    public function requireLocalUser(): AuthenticatedUser
    {
        $identity = $this->principals->currentPrincipal()?->actorIdentity();
        $user = $this->principals->currentUser();

        if ($identity === null || $user === null || $user->id() !== $identity->localUserId()) {
            throw new LocalActorRequiredException();
        }

        return $user;
    }

    /**
     * Returns the canonical audit identity for the local admin user
     */
    public function requireAuditActor(): AuditActor
    {
        return AuditActor::user($this->requireLocalUser()->id());
    }
}
