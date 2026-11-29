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

namespace Lemonade\Admin\Dashboard\Exception;

use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use RuntimeException;

/**
 * Indicates an API error for dashboard widgets
 */
final class DashboardWidgetApiException extends RuntimeException
{
    /**
     * Creates an API error with client-side code and HTTP status code
     */
    public function __construct(
        private readonly AdminErrorCode $error,
        private readonly HttpStatusCode $statusCode,
    ) {
        parent::__construct($error->value);
    }

    /**
     * Returns the error code for the client
     */
    public function errorCode(): string
    {
        return $this->error->value;
    }

    /**
     * Returns the HTTP error status as a number
     */
    public function status(): int
    {
        return $this->statusCode->value;
    }

    /**
     * Returns the API error code
     */
    public function error(): AdminErrorCode
    {
        return $this->error;
    }

    /**
     * Returns the HTTP error status code
     */
    public function statusCode(): HttpStatusCode
    {
        return $this->statusCode;
    }
}
