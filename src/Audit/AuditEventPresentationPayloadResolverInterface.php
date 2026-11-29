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
 * Modifies the display of the audit event based on its content
 */
interface AuditEventPresentationPayloadResolverInterface
{
    /**
     * Returns the translation key for a specific audit event
     *
     * @param array<string, mixed> $payload
     */
    public function translationKey(string $defaultTranslationKey, array $payload): string;

    /**
     * Returns the parameters for translating an audit event
     *
     * @param array<string, mixed> $payload
     * @return array<string, string>
     */
    public function params(array $payload): array;

    /**
     * Returns the label for the audit event entity
     *
     * @param array<string, mixed> $payload
     */
    public function entityLabel(string $entityKey, array $payload): string|null;
}
