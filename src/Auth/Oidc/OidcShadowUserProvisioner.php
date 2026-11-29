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

use Lemonade\Admin\Auth\LocalAuthenticationProvider;
use Lemonade\Admin\Identity\ExternalIdentityRepository;

/**
 * Connects a verified OIDC identity with a local shadow account
 */
final readonly class OidcShadowUserProvisioner
{
    /**
     * Creates a canonical OIDC identity provisioner
     */
    public function __construct(private readonly ExternalIdentityRepository $identities) {}

    /**
     * Returns an existing or new provisioned local account
     */
    public function localUserId(VerifiedExternalIdentity $identity, ?string $defaultRole = null): int
    {
        $existing = $this->identities->find($identity->issuer(), $identity->subject());
        if ($existing !== null) {
            $this->identities->transaction(function () use ($existing, $identity, $defaultRole): void {
                $this->assertAvailable($existing->userId());
                $this->syncExistingProfile($existing->userId(), $identity);
                $this->assignDefaultRole($existing->userId(), $defaultRole);
            });

            return $existing->userId();
        }

        try {
            return $this->identities->transaction(function () use ($identity, $defaultRole): int {
                $linked = $this->identities->find($identity->issuer(), $identity->subject());
                if ($linked !== null) {
                    $this->assertAvailable($linked->userId());
                    $this->syncExistingProfile($linked->userId(), $identity);
                    $this->assignDefaultRole($linked->userId(), $defaultRole);

                    return $linked->userId();
                }
                $email = $this->email($identity);
                if ($email !== null && $this->identities->findUserByEmail($email) !== null) {
                    throw new OidcProvisioningException('email_collision');
                }
                $userId = $this->identities->createShadowUser(
                    'oidc:' . hash('sha256', $identity->issuer() . "\0" . $identity->subject()),
                    $identity->firstName(),
                    $identity->lastName(),
                    $email,
                );
                $this->identities->create($userId, $identity->provider(), $identity->issuer(), $identity->subject());
                $this->assignDefaultRole($userId, $defaultRole);

                return $userId;
            });
        } catch (OidcProvisioningException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $linked = $this->identities->find($identity->issuer(), $identity->subject());
            if ($linked !== null) {
                $this->assertAvailable($linked->userId());

                return $linked->userId();
            }
            throw new OidcProvisioningException('provisioning_failed', previous: $exception);
        }
    }

    /**
     * Verifies the existing identity association without provisioning or profile modification
     */
    public function linkedLocalUserId(VerifiedExternalIdentity $identity): ?int
    {
        $linked = $this->identities->find($identity->issuer(), $identity->subject());
        if ($linked === null || $linked->providerKey() !== $identity->provider()) {
            return null;
        }
        $this->assertAvailable($linked->userId());

        return $linked->userId();
    }

    /**
     * Rejects inactive or deleted linked accounts
     */
    private function assertAvailable(int $userId): void
    {
        $state = $this->identities->userState($userId);
        if ($state === null || $state['active'] !== 1 || $state['deleted_at'] !== null) {
            throw new OidcProvisioningException('linked_user_unavailable');
        }
    }

    /**
     * Synchronizes secure profile values for the linked account
     */
    private function syncExistingProfile(int $userId, VerifiedExternalIdentity $identity): void
    {
        $email = $this->email($identity);
        if ($email !== null) {
            $owner = $this->identities->findUserByEmail($email);
            if ($owner !== null && $owner !== $userId) {
                $email = null;
            }
        }
        $this->identities->syncProfile($userId, $identity->firstName(), $identity->lastName(), $email);
    }

    /**
     * Assigns a configured role only to users without an assigned role
     */
    private function assignDefaultRole(int $userId, ?string $defaultRole): void
    {
        if ($defaultRole === null || $this->identities->hasRoleAssignment($userId)) {
            return;
        }
        $roleId = $this->identities->activeRoleIdByCode($defaultRole);
        if ($roleId === null) {
            throw new OidcProvisioningException('default_role_not_found');
        }

        $this->identities->assignRole($userId, $roleId);
    }

    /**
     * Returns the normalized and verified email address, or null if none exists
     */
    private function email(VerifiedExternalIdentity $identity): ?string
    {
        if ($identity->email() === null) {
            return null;
        }
        $email = LocalAuthenticationProvider::normalizeEmail($identity->email());

        return $email === '' ? null : $email;
    }
}
