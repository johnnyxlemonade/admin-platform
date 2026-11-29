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

namespace Lemonade\Admin\System\Users\Editor;

use Lemonade\Admin\Auth\LocalAuthenticationProvider;

/**
 * Handles normalized input for the user editor, performing schema validation
 */
final readonly class UserEditorInput
{
    /**
     * Sets profile values, lifecycle, credentials, role, and overrides
     */
    public function __construct(
        private string $firstName,
        private string $lastName,
        private string $email,
        private ?string $phone,
        private bool $active,
        private int $version,
        private ?string $localPassword,
        private ?int $roleId,
        /**
         * @var array<string, bool>|null
         */
        private ?array $permissionStates,
    ) {}

    /**
     * Creates a normalized input from data validated by the editor
     *
     * @param array<string, mixed> $data
     */
    public static function fromValidated(array $data): self
    {
        $roleId = isset($data['role']) && $data['role'] !== '' ? (int) $data['role'] : null;

        $overrides = null;
        if (array_key_exists('permissions', $data) && is_array($data['permissions'])) {
            $overrides = [];
            foreach ($data['permissions'] as $code => $allowed) {
                if (is_string($code) && in_array((string) $allowed, ['0', '1'], true)) {
                    $overrides[$code] = (string) $allowed === '1';
                }
            }
        }

        return new self(
            trim((string) $data['first_name']),
            trim((string) $data['last_name']),
            LocalAuthenticationProvider::normalizeEmail((string) $data['email']),
            isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            (string) $data['active'] === '1',
            (int) ($data['version'] ?? 1),
            isset($data['local_password']) && (string) $data['local_password'] !== '' ? (string) $data['local_password'] : null,
            $roleId,
            $overrides,
        );
    }

    public function email(): string
    {
        return $this->email;
    }

    public function firstName(): string
    {
        return $this->firstName;
    }

    public function lastName(): string
    {
        return $this->lastName;
    }

    public function phone(): ?string
    {
        return $this->phone;
    }

    public function active(): bool
    {
        return $this->active;
    }

    public function version(): int
    {
        return $this->version;
    }

    public function localPassword(): ?string
    {
        return $this->localPassword;
    }

    public function roleId(): ?int
    {
        return $this->roleId;
    }

    /**
     * Distinguishes unspecified overrides from the required change of the effective permission state
     *
     * @return array<string, bool>|null
     */
    public function permissionStates(): ?array
    {
        return $this->permissionStates;
    }
}
