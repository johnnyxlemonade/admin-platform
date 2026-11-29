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

use JsonException;
use Nyholm\Psr7\Request;
use Psr\Http\Client\ClientInterface;

/**
 * Handles the authenticated user identity
 */
final readonly class OidcMetadataDiscovery
{
    /**
     * Sets the data required for user authentication
     */
    public function __construct(private readonly ClientInterface $http) {}

    /**
     * Loads OIDC provider metadata
     */
    public function discover(OidcProviderConfiguration $configuration): OidcProviderMetadata
    {
        try {
            $response = $this->http->sendRequest(new Request('GET', rtrim($configuration->issuer(), '/') . '/.well-known/openid-configuration', ['Accept' => 'application/json']));
            if ($response->getStatusCode() !== 200) {
                throw new OidcProtocolException('discovery_unavailable');
            }
            $metadata = json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new OidcProtocolException('discovery_invalid');
        } catch (OidcProtocolException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw new OidcProtocolException('discovery_unavailable');
        }
        if (!is_array($metadata) || ($metadata['issuer'] ?? null) !== $configuration->issuer()) {
            throw new OidcProtocolException('discovery_issuer_invalid');
        }

        return new OidcProviderMetadata(
            $configuration->issuer(),
            $this->string($metadata, 'authorization_endpoint'),
            $this->string($metadata, 'token_endpoint'),
            $this->string($metadata, 'jwks_uri'),
            $this->strings($metadata['code_challenge_methods_supported'] ?? []),
            $this->nullableString($metadata, 'end_session_endpoint'),
        );
    }

    /**
     * Returns or processes a string value for identity verification
     * @param array<string, mixed> $metadata
     */
    private function string(array $metadata, string $key): string
    {
        $value = $metadata[$key] ?? null;
        if (!is_string($value) || $value === '') {
            throw new OidcProtocolException('discovery_invalid');
        }

        return $value;
    }

    /**
     * Returns or processes a nullable string value for identity verification
     * @param array<string, mixed> $metadata
     */
    private function nullableString(array $metadata, string $key): ?string
    {
        $value = $metadata[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Returns or processes the strings for identity verification
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn(mixed $item): bool => is_string($item)));
    }
}
