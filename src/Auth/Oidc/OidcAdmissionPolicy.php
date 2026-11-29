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

namespace Lemonade\Admin\Auth\Oidc;

/**
 * Verifies whether an OIDC account is authorized to access the administration
 */
final readonly class OidcAdmissionPolicy
{
    public function allows(OidcProviderConfiguration $configuration, VerifiedExternalIdentity $identity): bool
    {
        $requiredGroup = $configuration->requiredGroup();

        return $requiredGroup === null || in_array(trim($requiredGroup, '/'), $identity->groups(), true);
    }
}
