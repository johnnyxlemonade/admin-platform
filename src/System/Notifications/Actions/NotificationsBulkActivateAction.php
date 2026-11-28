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

namespace Lemonade\Admin\System\Notifications\Actions;

/**
 * Deleguje aktivaci vybranych oznameni a reset jejich zobrazeni prijemcum
 */
final class NotificationsBulkActivateAction extends NotificationBulkAction
{
    /**
     * Predava vyber lifecycle operaci aktivace s resetem zobrazeni
     *
     * @param list<int> $ids
     */
    protected function perform(array $ids): void
    {
        $this->lifecycle()->activateAndResetDisplayBatch($ids);
    }

    /**
     * Urci vysledek hromadne aktivace
     */
    protected function messageKey(): string
    {
        return 'notifications.actions.bulk_activated';
    }
}
