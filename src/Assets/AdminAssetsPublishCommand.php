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
 * Publikuje predpripravene Admin assety do public rootu aktualniho hosta
 */
final readonly class AdminAssetsPublishCommand implements CommandInterface
{
    /**
     * Nastavuje publisher Admin distribuce
     */
    public function __construct(private readonly AdminAssetPublisher $publisher) {}

    /**
     * Vraci stabilni nazev deploy prikazu
     */
    public function name(): string
    {
        return 'admin:assets:publish';
    }

    /**
     * Vraci popis zobrazovany v konzolovem seznamu prikazu
     */
    public function description(): string
    {
        return 'Publishes prebuilt Admin assets into the host public root.';
    }

    /**
     * Publikuje assety bez spousteni Node nebo Vite buildu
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
