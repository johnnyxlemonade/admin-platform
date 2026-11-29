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

use Lemonade\Admin\Auth\InternalAdminDestination;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Session\Contract\SessionInterface;

/**
 * Stores the temporary, unauthenticated MFA challenge for local login
 */
final readonly class MfaLoginChallengeStore
{
    private const string SESSION_KEY = 'admin.auth.mfa.challenge';
    private const int TTL_SECONDS = 300;

    public function __construct(
        private SessionInterface $session,
        private AdminRoutingConfiguration $routing,
    ) {}

    /**
     * Creates a challenge only with a safe internal target path
     */
    public function begin(int $userId, string $kind, ?string $intendedPath): void
    {
        $this->session->set(self::SESSION_KEY, [
            'userId' => $userId,
            'kind' => $kind,
            'issuedAt' => time(),
            'intendedPath' => InternalAdminDestination::isSafe($intendedPath, $this->routing) ? $intendedPath : null,
        ]);
    }

    /**
     * Returns a valid challenge or discards an expired and corrupted state
     *
     * @return array{userId:int,kind:string,intendedPath:string|null}|null
     */
    public function current(): ?array
    {
        $value = $this->session->get(self::SESSION_KEY);
        if (!is_array($value) || !is_int($value['userId'] ?? null) || !is_string($value['kind'] ?? null) || !is_int($value['issuedAt'] ?? null) || time() - $value['issuedAt'] > self::TTL_SECONDS) {
            $this->clear();
            return null;
        }

        return [
            'userId' => $value['userId'],
            'kind' => $value['kind'],
            'intendedPath' => InternalAdminDestination::isSafe($value['intendedPath'] ?? null, $this->routing) ? $value['intendedPath'] : null,
        ];
    }

    /**
     * Removes the challenge before establishing the final session identity
     */
    public function clear(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }
}
