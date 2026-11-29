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
 * Provides identity and localization for rendering the widget
 */
final readonly class DashboardWidgetContext
{
    /**
     * Creates a context for a specific local user
     */
    public function __construct(
        private AuthenticatedUser $localUser,
        private string $locale,
    ) {}

    /**
     * Creates a dashboard context for the local user
     */
    public static function forLocalUser(AuthenticatedUser $user, string $locale): self
    {
        return new self($user, $locale);
    }

    /**
     * Returns the local dashboard user
     */
    public function localUser(): AuthenticatedUser
    {
        return $this->localUser;
    }

    /**
     * Returns the canonical key for the owner of personal dashboard data
     */
    public function ownerKey(): string
    {
        return 'user:' . $this->localUser->id();
    }

    /**
     * Returns the active dashboard locale
     */
    public function locale(): string
    {
        return $this->locale;
    }
}
