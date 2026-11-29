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

namespace Lemonade\Admin\Auth\Mfa;

use InvalidArgumentException;

/**
 * Describes the locally configured TOTP authentication requirement chosen by the host application
 */
final readonly class AdminMfaConfiguration
{
    /**
     * Verifies that the enabled MFA mode and dependencies are active
     */
    public function __construct(
        public string $localRequirement = 'disabled',
        public ?string $issuer = null,
        public ?string $encryptionKey = null,
    ) {
        if (!in_array($localRequirement, ['disabled', 'optional', 'all'], true)) {
            throw new InvalidArgumentException('Admin MFA local requirement must be disabled, optional, or all.');
        }
        if ($localRequirement === 'disabled') {
            return;
        }
        if (trim((string) $issuer) === '') {
            throw new InvalidArgumentException('Enabled Admin MFA requires an issuer.');
        }
        $key = base64_decode((string) $encryptionKey, true);
        if ($key === false || strlen($key) !== 32) {
            throw new InvalidArgumentException('Enabled Admin MFA requires a base64 encoded 32-byte encryption key.');
        }
    }

    /**
     * Determines whether MFA capability is enabled
     */
    public function enabled(): bool
    {
        return $this->localRequirement !== 'disabled';
    }

    /**
     * Returns the binary encryption key only for the active MFA capability
     */
    public function binaryEncryptionKey(): string
    {
        $key = base64_decode((string) $this->encryptionKey, true);
        if ($key === false) {
            throw new \LogicException('Enabled Admin MFA encryption key is invalid.');
        }

        return $key;
    }
}
