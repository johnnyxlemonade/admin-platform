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

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use JsonException;
use Lemonade\Admin\Auth\Oidc\Contract\OidcJwksProviderInterface;

/**
 * Handles the authenticated user identity
 */
final readonly class OidcIdTokenVerifier
{
    private const int CLOCK_SKEW_SECONDS = 60;
    private const int MAX_ISSUED_AT_AGE_SECONDS = 86400;

    /**
     * Sets the data required for user authentication
     */
    public function __construct(private readonly OidcJwksProviderInterface $jwks) {}

    /**
     * Verifies the signature and validity of the OIDC token
     */
    public function verify(
        string $idToken,
        OidcProviderConfiguration $configuration,
        OidcProviderMetadata $metadata,
        string $expectedNonce,
        ?int $now = null,
    ): VerifiedExternalIdentity {
        $now ??= time();
        $header = $this->header($idToken);
        $algorithm = $header['alg'] ?? null;
        $kid = $header['kid'] ?? null;
        if (!is_string($algorithm) || !in_array($algorithm, $configuration->allowedIdTokenAlgorithms(), true) || $algorithm !== 'RS256') {
            throw new OidcProtocolException('id_token_algorithm_invalid');
        }
        if (!is_string($kid) || $kid === '') {
            throw new OidcProtocolException('id_token_kid_missing');
        }

        $claims = $this->verifiedClaims($idToken, $metadata, $kid, false);
        if ($claims === null) {
            $claims = $this->verifiedClaims($idToken, $metadata, $kid, true);
        }
        if ($claims === null) {
            throw new OidcProtocolException('id_token_signature_invalid');
        }

        $this->validateClaims($claims, $configuration, $metadata, $expectedNonce, $now);

        return new VerifiedExternalIdentity(
            $configuration->provider(),
            (string) $claims['iss'],
            (string) $claims['sub'],
            is_string($claims['email'] ?? null) ? $claims['email'] : null,
            $this->groups($claims['groups'] ?? null),
            is_string($claims['given_name'] ?? null) ? $claims['given_name'] : null,
            is_string($claims['family_name'] ?? null) ? $claims['family_name'] : null,
        );
    }

    /**
     * Returns or processes the header value for identity verification
     * @return array<string, mixed>
     */
    private function header(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new OidcProtocolException('id_token_malformed');
        }
        $encoded = strtr($parts[0], '-_', '+/');
        $decoded = base64_decode($encoded . str_repeat('=', (4 - strlen($encoded) % 4) % 4), true);
        if (!is_string($decoded)) {
            throw new OidcProtocolException('id_token_malformed');
        }
        try {
            $header = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new OidcProtocolException('id_token_malformed');
        }

        if (!is_array($header)) {
            throw new OidcProtocolException('id_token_malformed');
        }

        return $header;
    }

    /**
     * Verifies the RS256 signature and returns the payload without using external claim validation libraries
     *
     * @return array<string, mixed>|null
     */
    private function verifiedClaims(string $idToken, OidcProviderMetadata $metadata, string $kid, bool $refresh): ?array
    {
        try {
            $keySet = $this->jwks->keySet($metadata, $refresh);
            if (!isset($keySet[$kid])) {
                return null;
            }

            return $this->decodeSignature($idToken, $keySet[$kid]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Verifies the signature without modifying explicit admin validation time claims
     *
     * @return array<string, mixed>
     */
    private function decodeSignature(string $idToken, Key $key): array
    {
        $previousTimestamp = JWT::$timestamp;
        $previousLeeway = JWT::$leeway;
        try {
            JWT::$timestamp = 0;
            JWT::$leeway = PHP_INT_MAX;

            return (array) JWT::decode($idToken, $key);
        } finally {
            JWT::$timestamp = $previousTimestamp;
            JWT::$leeway = $previousLeeway;
        }
    }

    /**
     * Returns or processes the validateClaims value to verify identity
     * @param array<string, mixed> $claims
     */
    private function validateClaims(array $claims, OidcProviderConfiguration $configuration, OidcProviderMetadata $metadata, string $expectedNonce, int $now): void
    {
        if (($claims['iss'] ?? null) !== $configuration->issuer() || $metadata->issuer() !== $configuration->issuer()) {
            throw new OidcProtocolException('id_token_issuer_invalid');
        }
        $audiences = is_string($claims['aud'] ?? null) ? [$claims['aud']] : (is_array($claims['aud'] ?? null) ? $claims['aud'] : []);
        if (!in_array($configuration->clientId(), $audiences, true)) {
            throw new OidcProtocolException('id_token_audience_invalid');
        }
        $authorizedParty = $claims['azp'] ?? null;
        if ((count($audiences) > 1 && $authorizedParty !== $configuration->clientId()) || ($authorizedParty !== null && $authorizedParty !== $configuration->clientId())) {
            throw new OidcProtocolException('id_token_authorized_party_invalid');
        }
        if (!is_int($claims['exp'] ?? null) || $claims['exp'] < $now - self::CLOCK_SKEW_SECONDS) {
            throw new OidcProtocolException('id_token_expired');
        }
        if (isset($claims['nbf']) && (!is_int($claims['nbf']) || $claims['nbf'] > $now + self::CLOCK_SKEW_SECONDS)) {
            throw new OidcProtocolException('id_token_not_active');
        }
        if (!is_int($claims['iat'] ?? null) || $claims['iat'] > $now + self::CLOCK_SKEW_SECONDS || $claims['iat'] < $now - self::MAX_ISSUED_AT_AGE_SECONDS) {
            throw new OidcProtocolException('id_token_issued_at_invalid');
        }
        if (!is_string($claims['nonce'] ?? null) || !hash_equals($expectedNonce, $claims['nonce'])) {
            throw new OidcProtocolException('id_token_nonce_invalid');
        }
        if (!is_string($claims['sub'] ?? null) || trim($claims['sub']) === '') {
            throw new OidcProtocolException('id_token_subject_invalid');
        }
    }

    /**
     * Returns or processes the value of the 'groups' field for identity verification
     * @return list<string>
     */
    private function groups(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $groups = [];
        foreach ($value as $group) {
            if (is_string($group) && trim($group) !== '') {
                $groups[] = trim($group, '/');
            }
        }

        return array_values(array_unique($groups));
    }
}
