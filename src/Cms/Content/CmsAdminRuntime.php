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

namespace Lemonade\Admin\Cms\Content;

use Lemonade\Admin\Audit\AuditActor;
use Lemonade\Admin\Event\TransactionalEventCollector;
use Lemonade\Admin\Event\TransactionalEventProcessor;
use Lemonade\Admin\Identity\LocalUserDirectory;
use Lemonade\Admin\Localization\LanguageRegistry;
use Lemonade\Cms\Content\CmsContentRuntime;

/**
 * Connects CMS transactions to the Admin audit and local identity
 */
final readonly class CmsAdminRuntime implements CmsContentRuntime
{
    /**
     * Configures audit transactions, languages, and local users
     */
    public function __construct(
        private TransactionalEventProcessor $events,
        private LanguageRegistry $languages,
        private LocalUserDirectory $users,
    ) {}

    /**
     * Executes CMS modifications using the canonical local audit identity
     *
     * @template T
     * @param callable(\Lemonade\Cms\Content\CmsContentEvents):T $mutation
     * @return T
     */
    public function execute(int $actorUserId, callable $mutation): mixed
    {
        return $this->events->execute(
            AuditActor::user($actorUserId),
            static fn(TransactionalEventCollector $events): mixed => $mutation(new CmsAdminEvents($events)),
        );
    }

    /**
     * Verifies whether the content locale is currently active
     */
    public function isEnabledLocale(string $locale): bool
    {
        foreach ($this->languages->enabledLocales() as $language) {
            if ($language['code'] === $locale) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifies the existence of an un-deleted local owner
     */
    public function ownerExists(int $userId): bool
    {
        return $this->users->exists($userId);
    }
}
