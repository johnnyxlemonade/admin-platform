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

use LogicException;
use RuntimeException;

/**
 * Encrypts TOTP secrets using the AES-GCM key provided by the host application
 */
final readonly class MfaSecretCipher
{
    private const string CIPHER = 'aes-256-gcm';

    /**
     * Saves the binary key or the explicit disabled state of the cipher
     */
    private function __construct(private ?string $key) {}

    /**
     * Creates a cipher that rejects all cryptographic operations
     */
    public static function disabled(): self
    {
        return new self(null);
    }

    /**
     * Creates a cipher from the 256-bit binary key provided by the host application
     */
    public static function fromKey(string $key): self
    {
        if (strlen($key) !== 32) {
            throw new RuntimeException('MFA encryption key must contain exactly 32 bytes.');
        }

        return new self($key);
    }

    /**
     * Encrypts the value associated with a specific user
     */
    public function encrypt(string $value, int $userId): string
    {
        $key = $this->encryptionKey();
        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($value, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag, $this->aad($userId), 16);
        if ($ciphertext === false) {
            throw new RuntimeException('Unable to encrypt MFA secret.');
        }

        return 'v1.' . base64_encode($nonce . $tag . $ciphertext);
    }

    /**
     * Decrypts the value only for the original user
     */
    public function decrypt(string $envelope, int $userId): string
    {
        $key = $this->encryptionKey();
        if (!str_starts_with($envelope, 'v1.')) {
            throw new RuntimeException('Invalid MFA secret envelope.');
        }
        $payload = base64_decode(substr($envelope, 3), true);
        if ($payload === false || strlen($payload) < 29) {
            throw new RuntimeException('Invalid MFA secret envelope.');
        }
        $nonce = substr($payload, 0, 12);
        $tag = substr($payload, 12, 16);
        $ciphertext = substr($payload, 28);
        $value = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $nonce, $tag, $this->aad($userId));
        if ($value === false) {
            throw new RuntimeException('Unable to decrypt MFA secret.');
        }

        return $value;
    }

    /**
     * Creates user-bound, additionally verified data
     */
    private function aad(int $userId): string
    {
        return 'system_user_totp:' . $userId;
    }

    /**
     * Returns the active encryption key or rejects a disabled MFA flow
     */
    private function encryptionKey(): string
    {
        if ($this->key === null) {
            throw new LogicException('MFA secret cipher is disabled.');
        }

        return $this->key;
    }
}
