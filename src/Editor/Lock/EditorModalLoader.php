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
 * Processes the data required for the administrative editor
 */
final readonly class EditorModalLoader
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private EditorDispatcher $editors,
        private EditorLockManager $locks,
    ) {}

    /**
     * Loads editor data and verifies access to records
     */
    public function load(string $moduleCode, int $entityId): EditorLoaded
    {
        $editor = $this->editors->updateData($moduleCode, $entityId);
        $acquisition = $this->locks->acquireEditor($moduleCode, (string) $entityId);

        if (!$acquisition->acquired) {
            throw new EditorModalLockedException($acquisition->lockedBy);
        }

        return $editor;
    }
}
