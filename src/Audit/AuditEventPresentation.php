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

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Configures the display of an audit event in the administration interface
 */
final readonly class AuditEventPresentation
{
    /**
     * Creates an event display with an optional icon and content resolver
     */
    public function __construct(
        private string $eventCode,
        private string $translationKey,
        private AdminIcon|null $icon = null,
        private AuditEventPresentationPayloadResolverInterface|null $payloadResolver = null,
    ) {}

    /**
     * Returns the audit event code
     */
    public function eventCode(): string
    {
        return $this->eventCode;
    }

    /**
     * Returns the default event translation key
     */
    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /**
     * Returns an optional event icon
     */
    public function icon(): AdminIcon|null
    {
        return $this->icon;
    }

    /**
     * Returns the translated key modified according to the event content
     *
     * @param array<string, mixed> $payload
     */
    public function resolvedTranslationKey(array $payload): string
    {
        return $this->payloadResolver?->translationKey($this->translationKey, $payload) ?? $this->translationKey;
    }

    /**
     * Returns the translated parameters adjusted according to the event content
     *
     * @param array<string, mixed> $payload
     * @return array<string, string>|null
     */
    public function resolvedParams(array $payload): array|null
    {
        return $this->payloadResolver?->params($payload);
    }

    /**
     * Returns the entity label modified according to the event content
     *
     * @param array<string, mixed> $payload
     */
    public function resolvedEntityLabel(string $entityKey, array $payload): string|null
    {
        return $this->payloadResolver?->entityLabel($entityKey, $payload);
    }
}
