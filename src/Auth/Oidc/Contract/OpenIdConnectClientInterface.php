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
 * Urcuje kontrakt pro overeni nebo poskytnuti identity
 */
interface OpenIdConnectClientInterface
{
    /**
     * Nacita metadata OIDC poskytovatele
     */
    public function discover(OidcProviderConfiguration $configuration): OidcProviderMetadata;

    /**
     * Vraci nebo zpracovava hodnotu createauthorizationrequest pro overeni identity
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
     * Vraci nebo zpracovava hodnotu exchangeandverify pro overeni identity
     */
    public function exchangeAndVerify(
        OidcProviderConfiguration $configuration,
        OidcProviderMetadata $metadata,
        OidcAuthorizationCallback $callback,
        string $expectedNonce,
        string $codeVerifier,
    ): OidcVerifiedLogin;
}
