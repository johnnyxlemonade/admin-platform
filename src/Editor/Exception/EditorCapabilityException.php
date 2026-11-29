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

namespace Lemonade\Admin\Editor\Exception;

use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Indicates an error related to editor capabilities
 */
final class EditorCapabilityException extends RuntimeException
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private readonly HttpStatusCode $status,
        private readonly AdminErrorCode $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * Handles the status value in the editor configuration
     */
    public function status(): int
    {
        return $this->status->value;
    }

    /**
     * Handles the error code value in the editor configuration
     */
    public function errorCode(): string
    {
        return $this->errorCode->value;
    }

    /**
     * Handles the status code value in the editor configuration
     */
    public function statusCode(): HttpStatusCode
    {
        return $this->status;
    }

    /**
     * Handles the error value in the editor configuration
     */
    public function error(): AdminErrorCode
    {
        return $this->errorCode;
    }
}
