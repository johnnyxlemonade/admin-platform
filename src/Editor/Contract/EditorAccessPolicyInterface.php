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

namespace Lemonade\Admin\Editor\Contract;

/**
 * Urcuje operace, ktere muze editor vyzadovat od editoraccesspolicy
 */
interface EditorAccessPolicyInterface
{
    /**
     * Zpracovava hodnotu loadaccessdecision v konfiguraci editoru
     */
    public function loadAccessDecision(int $id): ?bool;

    /**
     * Zpracovava hodnotu saveaccessdecision v konfiguraci editoru
     */
    public function saveAccessDecision(int $id): ?bool;
}
