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

namespace Lemonade\Admin\Assets;

use Lemonade\Framework\Cli\CommandInterface;

/**
 * Publishes pre-prepared admin assets to the public root of the current host application
 */
final readonly class AdminAssetsPublishCommand implements CommandInterface
{
    /**
     * Configures the admin distribution publisher
     */
    public function __construct(private readonly AdminAssetPublisher $publisher) {}

    /**
     * Returns a stable deploy command name
     */
    public function name(): string
    {
        return 'admin:assets:publish';
    }

    /**
     * Returns the description displayed in the console list for the command
     */
    public function description(): string
    {
        return 'Publishes prebuilt Admin assets into the host public root.';
    }

    /**
     * Publishes assets without triggering Node or Vite build
     *
     * @param list<string> $args
     */
    public function run(array $args): int
    {
        unset($args);
        $this->publisher->publish();
        fwrite(STDOUT, "Admin assets published.\n");

        return 0;
    }
}
