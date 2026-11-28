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
 * Vymezuje kroky instalace aplikace
 */
enum InstallStep: string
{
    case Database = 'database';
    case Permissions = 'permissions';
    case Root = 'root';

    /**
     * Vraci serazene kroky cele instalace
     * @return list<self>
     */
    public static function pipeline(): array
    {
        return [self::Database, self::Permissions, self::Root];
    }

    /**
     * Vraci nasledujici krok instalacni posloupnosti
     */
    public function next(): ?self
    {
        $pipeline = self::pipeline();
        $index = array_search($this, $pipeline, true);

        return is_int($index) ? ($pipeline[$index + 1] ?? null) : null;
    }
}
