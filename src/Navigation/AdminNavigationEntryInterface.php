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

namespace Lemonade\Admin\Navigation;

/**
 * Defines the common contract for an administration navigation item
 */
interface AdminNavigationEntryInterface
{
    /**
     * Returns a stable navigation entry key
     */
    public function key(): string;

    /**
     * Returns the order of the navigation item or group
     */
    public function order(): int;
}
