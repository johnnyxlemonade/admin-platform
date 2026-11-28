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

use Lemonade\Admin\Auth\Oidc\Contract\OpenIdConnectClientInterface;

/**
 * Ridi odhlaseni pres OIDC poskytovatele
 */
final readonly class OidcLogoutService
{
    public function __construct(
        private OidcProviderConfiguration $configuration,
        private OpenIdConnectClientInterface $client,
    ) {}

    public function providerLogoutUrl(?string $idTokenHint): ?string
    {
        if (!$this->configuration->isEnabled()) {
            return null;
        }

        try {
            $endpoint = $this->client->discover($this->configuration)->endSessionEndpoint();
        } catch (\Throwable) {
            return null;
        }
        if ($endpoint === null) {
            return null;
        }

        $parameters = [
            'client_id' => $this->configuration->clientId(),
            'post_logout_redirect_uri' => $this->configuration->postLogoutRedirectUri(),
        ];
        if ($idTokenHint !== null && $idTokenHint !== '') {
            $parameters['id_token_hint'] = $idTokenHint;
        }

        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }
}
