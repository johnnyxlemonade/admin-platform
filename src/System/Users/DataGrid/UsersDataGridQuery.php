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

namespace Lemonade\Admin\System\Users\DataGrid;

use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Authorization\AuthorizationTargetPolicy;
use Lemonade\Admin\Authorization\CurrentPrincipalProviderInterface;
use Lemonade\Admin\DataGrid\Query\DataGridQuery;
use Lemonade\Admin\DataGrid\Query\QueryPage;
use Lemonade\Admin\System\Users\Models\UserModel;

/**
 * Retrieves user overview rows and determines the availability of unauthorized presentation actions
 */
final readonly class UsersDataGridQuery
{
    /**
     * Sets the user row resources and the current authorization context
     */
    public function __construct(
        private UserModel $users,
        private CurrentPrincipalProviderInterface $currentPrincipal,
        private AuthorizationService $authorization,
        private AuthorizationTargetPolicy $targets,
    ) {}

    /**
     * Populates the user data grid with non-authoritative access for the specified row
     *
     * @return QueryPage<array<string,mixed>>
     */
    public function page(DataGridQuery $query): QueryPage
    {
        $page = $this->users->listForDataGrid($query);
        $eligibility = $this->rowActionEligibility($page->items());
        /**
         * @var list<array<string,mixed>> $users
         */
        $users = array_map(static function (array $user) use ($eligibility): array {
            $user['action_eligibility'] = $eligibility[(int) $user['id']];
            return $user;
        }, $page->items());

        return new QueryPage($users, $page->page(), $page->perPage(), $page->total());
    }

    /**
     * Determines whether the presentation can offer lifecycle actions or MFA reset for each row
     *
     * @param list<array<string,mixed>> $users
     * @return array<int, array{deactivate:bool,delete:bool,mfa_reset:bool}>
     */
    public function rowActionEligibility(array $users): array
    {
        $actor = $this->currentPrincipal->currentUser();
        $actorIsSuperAdmin = $actor !== null && $this->authorization->isSuperAdmin($actor);
        $needsActiveSuperAdminCount = false;
        foreach ($users as $user) {
            if ($user['deleted_at'] === null && (int) $user['active'] === 1 && (int) ($user['is_super_admin'] ?? 0) === 1) {
                $needsActiveSuperAdminCount = true;
                break;
            }
        }
        $activeSuperAdminCount = $needsActiveSuperAdminCount ? $this->users->activeSuperAdminCount() : 0;

        $eligibility = [];
        foreach ($users as $user) {
            $id = (int) $user['id'];
            $active = (int) $user['active'] === 1;
            $deleted = $user['deleted_at'] !== null;
            $isSuperAdmin = (int) ($user['is_super_admin'] ?? 0) === 1;
            $anotherActiveSuperAdminExists = !$active || !$isSuperAdmin || $activeSuperAdminCount > 1;
            $mfaActive = (int) ($user['mfa_active'] ?? 0) === 1;
            $eligibility[$id] = [
                'deactivate' => $actor !== null
                    && $actor->id() !== $id
                    && (!$isSuperAdmin || $anotherActiveSuperAdminExists),
                'delete' => !$deleted
                    && $actor !== null
                    && $actor->id() !== $id
                    && (!$isSuperAdmin || $actorIsSuperAdmin)
                    && $anotherActiveSuperAdminExists,
                'mfa_reset' => !$deleted
                    && $mfaActive
                    && $actor !== null
                    && $this->authorization->hasPermission('system.users.mfa_reset')
                    && $this->targets->canTargetUser(
                        $actor,
                        new AuthenticatedUser($id, (string) $user['email']),
                    ),
            ];
        }

        return $eligibility;
    }
}
