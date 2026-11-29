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

use GuzzleHttp\ClientInterface as GuzzleClientInterface;
use League\OAuth2\Client\Provider\GenericProvider;
use Lemonade\Admin\Auth\Oidc\Contract\OpenIdConnectClientInterface;

/**
 * Handles the authenticated user identity
 */
final readonly class LeagueOpenIdConnectClient implements OpenIdConnectClientInterface
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(
        private OidcMetadataDiscovery $discovery,
        private OidcIdTokenVerifier $idTokens,
        private GuzzleClientInterface $http,
    ) {}

    /**
     * Loads OIDC provider metadata
     */
    public function discover(OidcProviderConfiguration $configuration): OidcProviderMetadata
    {
        return $this->discovery->discover($configuration);
    }

    /**
     * Returns or processes the value of createAuthorizationRequest for identity verification
     */
    public function createAuthorizationRequest(OidcProviderConfiguration $configuration, OidcProviderMetadata $metadata, string $state, string $nonce, string $codeVerifier, bool $forceReauthentication = false): string
    {
        if (!$configuration->isEnabled()) {
            throw new OidcProtocolException('provider_disabled');
        }
        if (!in_array('S256', $metadata->codeChallengeMethodsSupported(), true)) {
            throw new OidcProtocolException('pkce_s256_unsupported');
        }

        $parameters = [
            'response_type' => 'code',
            'client_id' => $configuration->clientId(),
            'redirect_uri' => $configuration->redirectUri(),
            'scope' => implode(' ', $configuration->scopes()),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ];
        if ($forceReauthentication) {
            $parameters['prompt'] = 'login';
            $parameters['max_age'] = '0';
        }
        return $metadata->authorizationEndpoint() . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Returns or processes the exchangeandverify value for identity verification
     */
    public function exchangeAndVerify(OidcProviderConfiguration $configuration, OidcProviderMetadata $metadata, OidcAuthorizationCallback $callback, string $expectedNonce, string $codeVerifier): OidcVerifiedLogin
    {
        if (!$configuration->isEnabled()) {
            throw new OidcProtocolException('provider_disabled');
        }
        if ($callback->hasError()) {
            throw new OidcProtocolException('authorization_error');
        }
        $code = $callback->code();
        if ($code === null) {
            throw new OidcProtocolException('authorization_code_missing');
        }
        try {
            $provider = new GenericProvider(
                [
                    'clientId' => $configuration->clientId(),
                    'clientSecret' => $configuration->clientSecret(),
                    'redirectUri' => $configuration->redirectUri(),
                    'urlAuthorize' => $metadata->authorizationEndpoint(),
                    'urlAccessToken' => $metadata->tokenEndpoint(),
                    'urlResourceOwnerDetails' => '',
                ],
                ['httpClient' => $this->http],
            );
            $provider->setPkceCode($codeVerifier);
            $token = $provider->getAccessToken('authorization_code', ['code' => $code]);
            $values = $token->getValues();
            $idToken = $values['id_token'] ?? null;
        } catch (\Throwable) {
            throw new OidcProtocolException('token_exchange_failed');
        }
        if (!is_string($idToken) || $idToken === '') {
            throw new OidcProtocolException('id_token_missing');
        }

        return new OidcVerifiedLogin(
            $this->idTokens->verify($idToken, $configuration, $metadata, $expectedNonce),
            $idToken,
        );
    }

    /**
     * Returns or processes the codeChallenge value for identity verification
     */
    public static function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }
}
