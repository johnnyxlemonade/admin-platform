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

use Lemonade\Framework\Cli\CommandInterface;

/**
 * Provides CLI access to installation adoption and root account recovery
 */
final readonly class InstallationCommand implements CommandInterface
{
    public const string NAME = 'admin:installation';
    public const string DESCRIPTION = 'Adopt an existing installation or recover its root account.';

    public function __construct(private InstallationService $installation) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): string
    {
        return self::DESCRIPTION;
    }

    /**
     * Reads the recovery password from a pipe or redirected file
     */
    public function run(array $args): int
    {
        if ($args === ['adopt']) {
            $this->installation->adoptExistingInstallation();
            fwrite(STDOUT, "Installation marked complete.\n");

            return 0;
        }
        if (count($args) === 2 && $args[0] === 'recover-root' && !stream_isatty(STDIN)) {
            $password = fgets(STDIN);
            if ($password !== false) {
                $this->installation->recoverRoot($args[1], rtrim($password, "\r\n"));
                fwrite(STDOUT, "Root access restored.\n");

                return 0;
            }
        }

        fwrite(STDERR, "Usage: admin:installation adopt | recover-root EMAIL < password-file\n");

        return 1;
    }
}
