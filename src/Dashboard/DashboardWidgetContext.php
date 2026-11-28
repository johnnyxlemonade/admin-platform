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

namespace Lemonade\Admin\Dashboard;

use Lemonade\Admin\Auth\AuthenticatedUser;

/**
 * Poskytuje identitu a lokalizaci pro vykresleni widgetu
 */
final readonly class DashboardWidgetContext
{
    /**
     * Vytvori kontext pro konkretniho lokalniho uzivatele
     */
    public function __construct(
        private AuthenticatedUser $localUser,
        private string $locale,
    ) {}

    /**
     * Vytvori kontext dashboardu pro lokalniho uzivatele
     */
    public static function forLocalUser(AuthenticatedUser $user, string $locale): self
    {
        return new self($user, $locale);
    }

    /**
     * Vrati lokalniho uzivatele dashboardu
     */
    public function localUser(): AuthenticatedUser
    {
        return $this->localUser;
    }

    /**
     * Vrati kanonicky klic vlastnika osobnich dashboardovych dat
     */
    public function ownerKey(): string
    {
        return 'user:' . $this->localUser->id();
    }

    /**
     * Vrati aktivni lokalizaci dashboardu
     */
    public function locale(): string
    {
        return $this->locale;
    }
}
