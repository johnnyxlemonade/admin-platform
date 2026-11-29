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

use Lemonade\Admin\Audit\AuditEventPresentationRegistry;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Framework\Localization\TranslatorInterface;

/**
 * Translates audit events into localized text, actors, and icons for administration
 */
final readonly class AuditEventPresenter
{
    public function __construct(
        private AuditEventPresentationRegistry $presentations,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Composes the localized event description from the registered presenter and payload
     *
     * @param array<string, mixed> $payload
     */
    public function description(string $eventCode, array $payload): string
    {
        $presentation = $this->presentations->presentation($eventCode);
        if ($presentation === null) {
            return $eventCode;
        }

        return $this->translator->get(
            $presentation->resolvedTranslationKey($payload),
            $presentation->resolvedParams($payload) ?? $this->scalarParams($payload),
        );
    }

    /**
     * Determines the displayed actor label, including system and external event information
     *
     * @param array{actor_email:string|null,actor_first_name:string|null,actor_last_name:string|null,actor_user_id:int|null,...} $event
     */
    public function actor(array $event): string
    {
        if (($event['actor_type'] ?? '') !== 'user') {
            if (($event['actor_type'] ?? '') === 'anonymous') {
                return $this->translator->get('audit.actor.anonymous');
            }
            if (($event['actor_type'] ?? '') === 'external') {
                return $this->translator->get('audit.actor.external');
            }

            return $this->translator->get('audit.actor.system');
        }
        $name = trim(($event['actor_first_name'] ?? '') . ' ' . ($event['actor_last_name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        if ($event['actor_email'] !== null && $event['actor_email'] !== '') {
            return $event['actor_email'];
        }

        return $this->translator->get('audit.actor.unknown', ['id' => (string) $event['actor_user_id']]);
    }

    /**
     * Selects the icon for a registered event or the default audit icon
     */
    public function icon(string $eventCode): AdminIcon
    {
        return $this->presentations->presentation($eventCode)?->icon() ?? AdminIcon::ClockHistory;
    }

    /**
     * Determines the target event from the presentation, payload, or entity key
     *
     * @param array<string, mixed> $payload
     */
    public function entityLabel(string $eventCode, string $entityKey, array $payload): string
    {
        $label = $this->presentations->presentation($eventCode)?->resolvedEntityLabel($entityKey, $payload);
        if ($label !== null) {
            return $label;
        }

        $target = $payload['user'] ?? null;
        if (is_scalar($target) && (string) $target !== '') {
            return (string) $target;
        }

        $module = $payload['module'] ?? null;
        if (str_starts_with($eventCode, 'system.module_') && is_string($module) && $module !== '') {
            return $this->moduleLabel($module);
        }

        return '#' . $entityKey;
    }

    /**
     * Localizes the module name if its presentation is registered
     */
    public function moduleLabel(string $moduleCode): string
    {
        $presentation = $this->presentations->modulePresentation($moduleCode);

        return $presentation === null ? $moduleCode : ($presentation->name() ?? $this->translator->get($presentation->nameKey()));
    }

    /**
     * Keeps only scalars from the payload that can be used as translation parameters
     *
     * @param array<string, mixed> $payload
     * @return array<string, string>
     */
    private function scalarParams(array $payload): array
    {
        $params = [];
        foreach ($payload as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $params[$key] = $value === null ? '' : (string) $value;
            }
        }

        return $params;
    }
}
