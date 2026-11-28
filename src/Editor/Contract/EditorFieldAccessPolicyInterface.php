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
 * Umoznuje editoru rozhodnout o pristupu k poli konkretniho zaznamu
 */
interface EditorFieldAccessPolicyInterface
{
    /**
     * Vrati rozhodnuti o pristupu k poli nebo jej prenecha dispeceru
     */
    public function fieldAccessDecision(int $id, string $field): ?bool;
}
