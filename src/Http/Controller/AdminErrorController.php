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
 * Obsluhuje HTTP pozadavky pro adminerror
 */
final readonly class AdminErrorController
{
    /**
     * Nastavuje zavislosti potrebne pro zpracovani pozadavku
     */
    public function __construct(
        private AdminResponseFactory $responses,
    ) {}

    /**
     * Vraci odpoved pro nenalezeny administracni cil
     */
    public function notFound(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->notFound($request);
    }
}
