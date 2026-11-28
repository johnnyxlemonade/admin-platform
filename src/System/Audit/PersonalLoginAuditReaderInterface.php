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

namespace Lemonade\Admin\System\Audit;

/**
 * Zpristupnuje osobni historii prihlaseni bez zavislosti na auditnim modelu
 */
interface PersonalLoginAuditReaderInterface
{
    /**
     * Nacita posledni udalosti prihlaseni dane identity
     *
     * @return list<array{created_at:string,payload:array<string,mixed>}>
     */
    public function recentLoginEvents(string $actorKey, int $limit): array;
}
