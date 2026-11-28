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
 * Deleguje reset zobrazeni vybranych aktivnich oznameni jejich prijemcum
 */
final class NotificationsBulkResetDisplayAction extends NotificationBulkAction
{
    /**
     * Predava vyber lifecycle operaci resetu zobrazeni
     *
     * @param list<int> $ids
     */
    protected function perform(array $ids): void
    {
        $this->lifecycle()->resetDisplayBatch($ids);
    }

    /**
     * Urci vysledek hromadneho resetu zobrazeni
     */
    protected function messageKey(): string
    {
        return 'notifications.actions.bulk_display_reset';
    }
}
