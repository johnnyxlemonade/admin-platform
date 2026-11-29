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

namespace Lemonade\Admin\Action\Exception;

use Lemonade\Admin\Editor\Lock\EditorLockOwner;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Describes an admin action exception for a JSON response
 */
final class ModuleActionException extends RuntimeException
{
    /**
     * Creates an exception with a status code and a client code
     */
    public function __construct(
        private readonly HttpStatusCode $status,
        private readonly AdminErrorCode $errorCode,
        string $message,
        private readonly ?EditorLockOwner $lockedBy = null,
        private readonly bool $recordConflict = false,
    ) {
        parent::__construct($message);
    }

    /**
     * Returns the HTTP error status as a number
     */
    public function status(): int
    {
        return $this->status->value;
    }

    /**
     * Returns the error code for the admin client
     */
    public function errorCode(): string
    {
        return $this->errorCode->value;
    }

    /**
     * Returns the HTTP error status code
     */
    public function statusCode(): HttpStatusCode
    {
        return $this->status;
    }

    /**
     * Returns the error code for the admin client
     */
    public function error(): AdminErrorCode
    {
        return $this->errorCode;
    }

    /**
     * Returns the owner of the conflicting lock if one exists
     */
    public function lockedBy(): ?EditorLockOwner
    {
        return $this->lockedBy;
    }

    /**
     * Determines whether the error indicates a record conflict
     */
    public function isRecordConflict(): bool
    {
        return $this->recordConflict;
    }
}
