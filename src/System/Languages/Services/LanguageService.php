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

namespace Lemonade\Admin\System\Languages\Services;

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Auth\AuthenticatedUser;
use Lemonade\Admin\Event\DomainEvent;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalActorGuard;
use Lemonade\Admin\System\Languages\Models\LanguageModel;
use Lemonade\Admin\System\Languages\Models\LanguageRecord;
use Lemonade\Framework\Database\Exception\DatabaseException;
use RuntimeException;

/**
 * Manages language variations, audit, and default invariant checks
 */
final readonly class LanguageService
{
    /**
     * Configures persistence, audit transactions, and local actor verification
     */
    public function __construct(
        private LanguageModel $languages,
        private TransactionalEventProcessor $events,
        private LocalActorGuard $actors,
    ) {}

    /**
     * Loads the language based on the internal identifier or indicates its unavailability
     */
    public function detail(int $id): LanguageRecord
    {
        $language = $this->languages->findLanguage($id);
        if ($language === null) {
            throw new RuntimeException('languages.validation.not_found');
        }

        return $language;
    }

    /**
     * Creates a language with a unique business key and verifies the default invariant
     */
    public function create(string $code, string $name, bool $enabled, int $sortOrder): int
    {
        $actor = $this->actor();
        $code = LanguageModel::normalizeCode($code);
        if ($code === '' || $this->languages->codeExists($code)) {
            throw new RuntimeException('languages.validation.code_taken');
        }

        try {
            return $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($code, $name, $enabled, $sortOrder): int {
                $id = $this->languages->createLanguage($code, $name, $enabled, $sortOrder);
                $this->assertEnabledDefaultExists();
                $events->record(new DomainEvent('system.languages.created', 'system.languages', 'language', (string) $id, ['code' => $code, 'name' => $name]));

                return $id;
            });
        } catch (DatabaseException $exception) {
            if ($this->languages->codeExists($code)) {
                throw new RuntimeException('languages.validation.code_taken', previous: $exception);
            }

            throw $exception;
        }
    }

    /**
     * Stores only the name and sort order, without modifying the code or status
     */
    public function update(int $id, string $name, int $sortOrder): void
    {
        $actor = $this->actor();
        $language = $this->detail($id);
        $changes = [];
        if ($language->name() !== $name) {
            $changes['name'] = $name;
        }
        if ($language->sortOrder() !== $sortOrder) {
            $changes['sort_order'] = $sortOrder;
        }
        if ($changes === []) {
            return;
        }

        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $name, $sortOrder, $changes, $language): void {
            $this->languages->updateLanguage($id, $name, $sortOrder);
            $this->assertEnabledDefaultExists();
            $events->record(new DomainEvent(
                'system.languages.updated',
                'system.languages',
                'language',
                (string) $id,
                ['code' => $language->code(), 'changes' => $changes],
            ));

        });
    }

    /**
     * Changes the language state and prevents the deactivation of default records
     */
    public function setEnabled(int $id, bool $enabled): void
    {
        $actor = $this->actor();
        $language = $this->detail($id);
        if ($language->enabled() === $enabled) {
            return;
        }
        if (!$enabled && $language->isDefault()) {
            throw new RuntimeException('languages.validation.default_cannot_be_disabled');
        }
        $eventCode = $enabled ? 'system.languages.enabled' : 'system.languages.disabled';
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $enabled, $eventCode, $language): void {
            $this->languages->updateEnabled($id, $enabled);
            $this->assertEnabledDefaultExists();
            $events->record(new DomainEvent(
                $eventCode,
                'system.languages',
                'language',
                (string) $id,
                ['code' => $language->code(), 'name' => $language->name()],
            ));
        });
    }

    /**
     * Sets the enabled language as the single default record
     */
    public function setDefault(int $id): void
    {
        $actor = $this->actor();
        $language = $this->detail($id);
        if (!$language->enabled()) {
            throw new RuntimeException('languages.validation.default_must_be_enabled');
        }
        if ($language->isDefault() && $this->languages->enabledDefaultCount() === 1) {
            return;
        }
        $this->events->execute(AuditActor::user($actor->id()), function (TransactionalEventCollector $events) use ($id, $language): void {
            $this->languages->clearDefaults();
            $this->languages->setDefault($id);
            $this->assertEnabledDefaultExists();
            $events->record(new DomainEvent(
                'system.languages.default_changed',
                'system.languages',
                'language',
                (string) $id,
                ['code' => $language->code(), 'name' => $language->name()],
            ));
        });
    }

    /**
     * Checks that exactly one enabled default language exists after a mutation
     */
    private function assertEnabledDefaultExists(): void
    {
        if ($this->languages->enabledDefaultCount() !== 1) {
            throw new RuntimeException('languages.validation.default_invariant');
        }
    }

    /**
     * Requires a local user for the audited version
     */
    private function actor(): AuthenticatedUser
    {
        return $this->actors->requireLocalUser();
    }
}
