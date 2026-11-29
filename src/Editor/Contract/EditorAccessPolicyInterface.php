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
 * Defines the operations that the editor may request from the editor access policy
 */
interface EditorAccessPolicyInterface
{
    /**
     * Processes the loadAccessDecision value in the editor configuration
     */
    public function loadAccessDecision(int $id): ?bool;

    /**
     * Handles the saveAccessDecision value in the editor configuration
     */
    public function saveAccessDecision(int $id): ?bool;
}
