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

namespace Lemonade\Admin\Auth\Oidc\Contract;

use Firebase\JWT\Key;
use Lemonade\Admin\Auth\Oidc\OidcProviderMetadata;

/**
 * Urcuje kontrakt pro overeni nebo poskytnuti identity
 */
interface OidcJwksProviderInterface
{
    /**
     * Vraci klice JWKS indexovane podle kid
     *
     * @return array<string, Key>
     */
    public function keySet(OidcProviderMetadata $metadata, bool $refresh = false): array;
}
