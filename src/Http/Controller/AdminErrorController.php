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

namespace Lemonade\Admin\Http\Controller;

use Lemonade\Admin\Http\AdminResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for admin error
 */
final readonly class AdminErrorController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminResponseFactory $responses,
    ) {}

    /**
     * Returns a response for a not found administrative target
     */
    public function notFound(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->notFound($request);
    }
}
