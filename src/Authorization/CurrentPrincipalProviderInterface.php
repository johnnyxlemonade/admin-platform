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
 * Defines the source of the currently logged-in identity for authorization
 */
interface CurrentPrincipalProviderInterface
{
    /**
     * Returns the currently logged-in identity for authorization
     */
    public function currentPrincipal(): ?AdminPrincipalInterface;

    /**
     * Returns the currently logged-in user
     */
    public function currentUser(): ?AuthenticatedUser;
}
