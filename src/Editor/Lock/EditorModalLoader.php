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

namespace Lemonade\Admin\Editor\Lock;

use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\EditorLoaded;

/**
 * Zpracovava data potrebna pro administracni editor
 */
final readonly class EditorModalLoader
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
     */
    public function __construct(
        private EditorDispatcher $editors,
        private EditorLockManager $locks,
    ) {}

    /**
     * Nacita data editoru a overuje pristup k zaznamu
     */
    public function load(string $moduleCode, int $entityId): EditorLoaded
    {
        $editor = $this->editors->updateData($moduleCode, $entityId);
        $acquisition = $this->locks->acquire($moduleCode, (string) $entityId);

        if (!$acquisition->acquired) {
            throw new EditorModalLockedException($acquisition->lockedBy);
        }

        return $editor;
    }
}
