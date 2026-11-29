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

use Lemonade\Framework\Database\Connection\DatabaseConfig;

/**
 * Validates database settings before installation
 */
final readonly class DatabaseConfigurationValidator
{
    public function errorCode(DatabaseConfig $config): ?string
    {
        if (trim($config->host()) === '') {
            return 'host';
        }
        if ($config->port() < 1 || $config->port() > 65535) {
            return 'port';
        }
        if (trim($config->database()) === '') {
            return 'name';
        }
        if (trim($config->username()) === '') {
            return 'user';
        }

        return null;
    }

    public function isValid(DatabaseConfig $config): bool
    {
        return $this->errorCode($config) === null;
    }
}
