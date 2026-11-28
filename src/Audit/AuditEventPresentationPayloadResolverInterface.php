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

namespace Lemonade\Admin\Audit;

/**
 * Upravuje zobrazeni auditni udalosti podle jejiho obsahu
 */
interface AuditEventPresentationPayloadResolverInterface
{
    /**
     * Vrati prekladovy klic pro konkretni auditni udalost
     *
     * @param array<string, mixed> $payload
     */
    public function translationKey(string $defaultTranslationKey, array $payload): string;

    /**
     * Vrati parametry pro preklad auditni udalosti
     *
     * @param array<string, mixed> $payload
     * @return array<string, string>
     */
    public function params(array $payload): array;

    /**
     * Vrati popisek entity auditni udalosti
     *
     * @param array<string, mixed> $payload
     */
    public function entityLabel(string $entityKey, array $payload): string|null;
}
