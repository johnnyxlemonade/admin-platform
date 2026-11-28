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

namespace Lemonade\Admin\Identity;

/**
 * Nese canonical vazbu externi identity na uzivatele
 */
final readonly class ExternalIdentityLink
{
    /**
     * Vytvari vazbu s lokalnim uzivatelem
     */
    public function __construct(
        private int $userId,
        private string $providerKey,
        private string $issuer,
        private string $subject,
    ) {}

    /**
     * Vraci lokalni identifikator uzivatele
     */
    public function userId(): int
    {
        return $this->userId;
    }

    /**
     * Vraci technicky klic poskytovatele
     */
    public function providerKey(): string
    {
        return $this->providerKey;
    }

    /**
     * Vraci OIDC issuer
     */
    public function issuer(): string
    {
        return $this->issuer;
    }

    /**
     * Vraci OIDC subject
     */
    public function subject(): string
    {
        return $this->subject;
    }
}
