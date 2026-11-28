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

use Lemonade\Admin\Routing\AdminRoutingConfiguration;

/**
 * Overuje bezpecny cil po prihlaseni do administrace
 */
final readonly class InternalAdminDestination
{
    /**
     * Overi zda cil vede na bezpecnou interni cestu administrace
     */
    public static function isSafe(?string $destination, AdminRoutingConfiguration $routing): bool
    {
        $path = is_string($destination) ? explode('?', $destination, 2)[0] : '';

        return is_string($destination)
            && $routing->contains($path)
            && !str_starts_with($destination, '//')
            && !str_contains($destination, '\\')
            && preg_match('/[\r\n]/', $destination) !== 1;
    }
}
