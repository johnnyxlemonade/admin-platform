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
 * Oznamuje chybu pri editormodallocked
 */
final class EditorModalLockedException extends RuntimeException
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
     */
    public function __construct(
        private readonly ?EditorLockOwner $lockedBy,
    ) {
        parent::__construct('Editor record is locked.');
    }

    /**
     * Zpracovava hodnotu lockedby v konfiguraci editoru
     */
    public function lockedBy(): ?EditorLockOwner
    {
        return $this->lockedBy;
    }
}
