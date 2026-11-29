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
 * Describes the identity data transfer process using OIDC
 */
final readonly class OidcAuthorizationCallback
{
    /**
     * Sets the data required for user authentication
     */
    private function __construct(
        private ?string $code,
        private ?string $state,
        private ?string $error,
    ) {}

    /**
     * Returns or processes the value of fromQuery for identity verification
     * @param array<string, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        return new self(
            self::value($query, 'code'),
            self::value($query, 'state'),
            self::value($query, 'error'),
        );
    }

    /**
     * Returns or processes the 'code' value for identity verification
     */
    public function code(): ?string
    {
        return $this->code;
    }

    /**
     * Returns or processes the state value for identity verification
     */
    public function state(): ?string
    {
        return $this->state;
    }

    /**
     * Returns or processes the error value for identity verification
     */
    public function error(): ?string
    {
        return $this->error;
    }

    /**
     * Determines if an error occurred
     */
    public function hasError(): bool
    {
        return $this->error !== null;
    }

    /**
     * Returns or processes the value for identity verification
     * @param array<string, mixed> $query
     */
    private static function value(array $query, string $key): ?string
    {
        $value = $query[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
