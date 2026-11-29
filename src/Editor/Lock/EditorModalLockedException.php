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

use RuntimeException;

/**
 * Indicates an error when the editor modal is locked
 */
final class EditorModalLockedException extends RuntimeException
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private readonly ?EditorLockOwner $lockedBy,
    ) {
        parent::__construct('Editor record is locked.');
    }

    /**
     * Processes the "lockedby" value in the editor configuration
     */
    public function lockedBy(): ?EditorLockOwner
    {
        return $this->lockedBy;
    }
}
