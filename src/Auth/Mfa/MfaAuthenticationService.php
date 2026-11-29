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

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Audit\AuditLogWriterInterface;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Framework\Database\Database;

/**
 * Manages MFA decision-making, final user authentication, and secure audit events
 */
final readonly class MfaAuthenticationService
{
    /**
     * Configures MFA policy, credentials, audit, and local account verification
     */
    public function __construct(
        private AdminMfaConfiguration $configuration,
        private TotpCredentialService $credentials,
        private Database $database,
        private AuditLogWriterInterface $audit,
    ) {}

    /**
     * The next step after successful local password authentication
     */
    public function loginRequirement(AuthenticatedUser $user): string
    {
        if (!$this->configuration->enabled()) {
            return 'login';
        }

        if ($this->credentials->hasActiveCredential($user->id())) {
            return 'challenge';
        }

        return $this->configuration->localRequirement === 'all' ? 'enroll' : 'login';
    }

    /**
     * Reloads the account for the final local login and rejects lifecycle changes
     */
    public function eligibleUser(int $userId): ?AuthenticatedUser
    {
        $rows = $this->database->select(
            'SELECT id, email FROM system_user WHERE id = ? AND active = 1 AND deleted_at IS NULL AND password_hash IS NOT NULL AND password_hash != ? LIMIT 1',
            [$userId, ''],
        );
        if ($rows === []) {
            return null;
        }

        return new AuthenticatedUser((int) $rows[0]['id'], (string) $rows[0]['email']);
    }

    /**
     * Records MFA enrollment without sensitive values
     */
    public function enrolled(int $userId): void
    {
        $this->event('system.authentication.mfa_enrolled', $userId);
    }

    /**
     * Records MFA disable without sensitive values
     */
    public function disabled(int $userId): void
    {
        $this->event('system.authentication.mfa_disabled', $userId);
    }

    /**
     * Writes an administrative reset without sensitive values
     */
    public function reset(int $actorUserId, int $targetUserId): void
    {
        $this->audit->record(
            new DomainEvent('system.authentication.mfa_reset', 'system.authentication', 'user', (string) $targetUserId, []),
            AuditActor::user($actorUserId),
        );
    }

    /**
     * Records only terminal login challenge failures
     */
    public function challengeFailed(int $userId): void
    {
        $this->event('system.authentication.mfa_challenge_failed', $userId);
    }

    /**
     * Records a self-service MFA event with the same actor and target
     */
    private function event(string $code, int $userId): void
    {
        $this->audit->record(
            new DomainEvent($code, 'system.authentication', 'user', (string) $userId, []),
            AuditActor::user($userId),
        );
    }
}
