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

use Lemonade\Admin\Auth\Oidc\OidcAuthorizationCallback;
use Lemonade\Admin\Auth\Oidc\OidcProviderConfiguration;
use Lemonade\Admin\Auth\Oidc\OidcProviderMetadata;
use Lemonade\Admin\Auth\Oidc\OidcVerifiedLogin;

/**
 * Defines the contract for authenticating or providing identity
 */
interface OpenIdConnectClientInterface
{
    /**
     * Loads OIDC provider metadata
     */
    public function discover(OidcProviderConfiguration $configuration): OidcProviderMetadata;

    /**
     * Returns or processes the value of createAuthorizationRequest for identity verification
     */
    public function createAuthorizationRequest(
        OidcProviderConfiguration $configuration,
        OidcProviderMetadata $metadata,
        string $state,
        string $nonce,
        string $codeVerifier,
        bool $forceReauthentication = false,
    ): string;

    /**
     * Returns or processes the exchangeandverify value for identity verification
     */
    public function exchangeAndVerify(
        OidcProviderConfiguration $configuration,
        OidcProviderMetadata $metadata,
        OidcAuthorizationCallback $callback,
        string $expectedNonce,
        string $codeVerifier,
    ): OidcVerifiedLogin;
}
