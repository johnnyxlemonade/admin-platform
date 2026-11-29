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

namespace Lemonade\Admin\Http;

use Lemonade\Admin\Action\Exception\ModuleActionException;
use Lemonade\Admin\Editor\Lock\EditorLockConflictMessage;
use Lemonade\Admin\Editor\Lock\EditorLockOwner;
use Lemonade\Admin\Routing\AdminRoutingConfiguration;
use Lemonade\Framework\Http\Request\HttpRequestInspector;
use Lemonade\Framework\Session\Flash\FlashBagInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Converts authorization errors into administration responses
 */
final readonly class AdminAuthorizationResponseHandler
{
    public const string FLASH_KEY = 'admin.message';
    public const string MESSAGE_KEY = 'admin.authorization.forbidden';
    public const string RECORD_NOT_FOUND_MESSAGE_KEY = 'admin.record.not_found';
    public const string RECORD_LOCKED_MESSAGE_KEY = 'admin.editor.record_locked';
    public const string RECORD_LOCKED_BY_MESSAGE_KEY = 'admin.editor.record_locked_by';
    public const string RECORD_CONFLICT_MESSAGE_KEY = 'admin.editor.record_conflict';

    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private HttpRequestInspector $requests,
        private AdminRoutingConfiguration $routing,
    ) {}

    /**
     * Determines whether the "wantsJson" condition is met
     */
    public function wantsJson(ServerRequestInterface $request): bool
    {
        $path = $request->getUri()->getPath();

        $basePath = preg_quote($this->routing->basePath, '#');

        return str_starts_with($path, $this->routing->path('/api/'))
            || preg_match('#^' . $basePath . '/[^/]+/ajax(?:/|$)#D', $path) === 1
            || $this->requests->wantsJson($request);
    }

    /**
     * Handles the flashForbidden step in the administration HTTP flow
     */
    public function flashForbidden(FlashBagInterface $flash): void
    {
        $flash->set(self::FLASH_KEY, ['type' => 'warning', 'key' => self::MESSAGE_KEY]);
    }

    /**
     * Handles the flashrecordnotfound step in the administration HTTP flow
     */
    public function flashRecordNotFound(FlashBagInterface $flash): void
    {
        $flash->set(self::FLASH_KEY, ['type' => 'warning', 'key' => self::RECORD_NOT_FOUND_MESSAGE_KEY]);
    }

    /**
     * Handles the flashrecordlocked step in the administration HTTP flow
     */
    public function flashRecordLocked(FlashBagInterface $flash, ?EditorLockOwner $owner = null, ?EditorLockConflictMessage $message = null): void
    {
        $messageKey = $this->lockConflictMessageKey($owner, $message);
        $messageParams = $this->lockConflictMessageParams($owner, $message);
        $flash->set(self::FLASH_KEY, [
            'type' => 'warning',
            'key' => $messageKey,
            'params' => $messageParams,
        ]);
    }

    /**
     * Handles the flashrecordconflict step in the administration HTTP flow
     */
    public function flashRecordConflict(FlashBagInterface $flash): void
    {
        $flash->set(self::FLASH_KEY, ['type' => 'warning', 'key' => self::RECORD_CONFLICT_MESSAGE_KEY]);
    }

    /**
     * Handles the forbiddenPayload step in the administration HTTP flow
     * @return array{success:false,error:array{code:string,messageKey:string},messageKey:string}
     */
    public function forbiddenPayload(AdminErrorCode $code = AdminErrorCode::PERMISSION_DENIED): array
    {
        return [
            'success' => false,
            'error' => ['code' => $code->value, 'messageKey' => self::MESSAGE_KEY],
            'messageKey' => self::MESSAGE_KEY,
        ];
    }

    /**
     * Handles the recordNotFoundPayload step in the administration HTTP flow
     * @return array{success:false,error:array{code:string,messageKey:string},messageKey:string}
     */
    public function recordNotFoundPayload(): array
    {
        return [
            'success' => false,
            'error' => ['code' => AdminErrorCode::NOT_FOUND->value, 'messageKey' => self::RECORD_NOT_FOUND_MESSAGE_KEY],
            'messageKey' => self::RECORD_NOT_FOUND_MESSAGE_KEY,
        ];
    }

    /**
     * Handles the recordconflictpayload step in the administration HTTP flow
     * @return array{success:false,error:array{code:string,messageKey:string},messageKey:string}
     */
    public function recordConflictPayload(): array
    {
        return [
            'success' => false,
            'error' => ['code' => AdminErrorCode::LOCK_CONFLICT->value, 'messageKey' => self::RECORD_CONFLICT_MESSAGE_KEY],
            'messageKey' => self::RECORD_CONFLICT_MESSAGE_KEY,
        ];
    }

    /**
     * Handles the moduleActionConflictPayload step in the administration HTTP flow
     * @return array{success:false,error:array{code:string,messageKey:string,lockedBy?:array{userId:int|null,displayName:string}|null},messageKey:string,messageParams?:array<string,string>}
     */
    public function moduleActionConflictPayload(ModuleActionException $exception): array
    {
        if ($exception->isRecordConflict()) {
            return $this->recordConflictPayload();
        }

        return $this->recordLockedPayload($exception->lockedBy());
    }

    /**
     * Handles the recordLockedPayload step in the administration HTTP flow
     * @return array{success:false,error:array{code:string,messageKey:string,lockedBy:array{userId:int|null,displayName:string}|null},messageKey:string,messageParams:array<string,string>}
     */
    public function recordLockedPayload(?EditorLockOwner $owner = null, ?EditorLockConflictMessage $message = null): array
    {
        $lockedBy = $owner === null ? null : ['userId' => $owner->userId, 'displayName' => $owner->displayName];
        $messageKey = $this->lockConflictMessageKey($owner, $message);
        $messageParams = $this->lockConflictMessageParams($owner, $message);

        return [
            'success' => false,
            'error' => ['code' => AdminErrorCode::LOCK_CONFLICT->value, 'messageKey' => $messageKey, 'lockedBy' => $lockedBy],
            'messageKey' => $messageKey,
            'messageParams' => $messageParams,
        ];
    }

    /**
     * Handles the lockconflictmessagekey step in the administration HTTP flow
     */
    private function lockConflictMessageKey(?EditorLockOwner $owner, ?EditorLockConflictMessage $message): string
    {
        if ($message !== null && ($owner !== null || $message->key !== self::RECORD_LOCKED_BY_MESSAGE_KEY)) {
            return $message->key;
        }

        return $owner === null
            ? self::RECORD_CONFLICT_MESSAGE_KEY
            : self::RECORD_LOCKED_BY_MESSAGE_KEY;
    }

    /**
     * Handles the lockConflictMessageParams step in the administration HTTP flow
     * @return array<string, string>
     */
    private function lockConflictMessageParams(?EditorLockOwner $owner, ?EditorLockConflictMessage $message): array
    {
        if ($message !== null && ($owner !== null || $message->key !== self::RECORD_LOCKED_BY_MESSAGE_KEY)) {
            return $message->params;
        }

        return $owner === null ? [] : ['name' => $owner->displayName];
    }
}
