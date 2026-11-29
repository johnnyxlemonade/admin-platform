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
 * Allows the editor to determine access to a specific record's field
 */
interface EditorFieldAccessPolicyInterface
{
    /**
     * Returns the decision regarding access to the field or delegates the decision to the dispatcher
     */
    public function fieldAccessDecision(int $id, string $field): ?bool;
}
