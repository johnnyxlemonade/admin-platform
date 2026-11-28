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

namespace Lemonade\Admin\Authorization;

use Lemonade\Admin\Auth\AdminPrincipalInterface;
use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Definuje zdroj aktualni prihlasene identity pro autorizaci
 */
interface CurrentPrincipalProviderInterface
{
    /**
     * Vrati aktualni prihlasenou identitu pro autorizaci
     */
    public function currentPrincipal(): ?AdminPrincipalInterface;

    /**
     * Vrati aktualniho prihlaseneho uzivatele
     */
    public function currentUser(): ?AuthenticatedUser;
}
