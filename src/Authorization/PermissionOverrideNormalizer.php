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

/**
 * Normalizes individual permission changes
 */
final readonly class PermissionOverrideNormalizer
{
    /**
     * @param list<string> $rolePermissionCodes
     * @param array<string,bool> $requestedStates
     * @return array<string,string>
     */
    public function normalize(array $rolePermissionCodes, array $requestedStates): array
    {
        $inherited = array_fill_keys($rolePermissionCodes, true);
        $overrides = [];
        foreach ($requestedStates as $code => $state) {
            $requestedAllowed = $state;
            if ($requestedAllowed !== isset($inherited[$code])) {
                $overrides[$code] = $requestedAllowed ? 'allow' : 'deny';
            }
        }
        return $overrides;
    }
}
