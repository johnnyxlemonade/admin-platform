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

namespace Lemonade\Admin\Install;

/**
 * Provides the canonical installation state for the HTTP lifecycle
 */
interface InstallationStateInterface
{
    /**
     * Checks completion and repairs the marker when a legacy root exists
     */
    public function isInstalled(): bool;

    /**
     * Determines the database status, schema, and root account
     *
     * @return array{databaseConnected:bool,databaseSchema:bool,rootAccount:bool}
     */
    public function state(): array;
}
