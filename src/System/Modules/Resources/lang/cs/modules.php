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

return [
    'module' => [
        'name' => 'Moduly',
        'description' => 'Přehled modulů dostupných v Composer instalaci.',
    ],

    'widgets' => [
        'active' => [
            'title' => 'Dostupné moduly',
            'description' => 'Přehled modulů dostupných v administraci.',
            'empty' => 'Pro váš účet nejsou dostupné žádné moduly.',
            'groups' => [
                'system' => 'Systémové moduly',
                'modules' => 'CMS moduly',
                'content-types' => 'Vlastní obsahové typy',
            ],
        ],
    ],

    'list' => [
        'title' => 'Moduly',
        'description' => 'Moduly dostupné v aktuální Composer instalaci.',
        'all' => 'Všechny',
        'search' => 'Hledat moduly',
        'loading' => 'Načítání modulů…',
        'empty' => 'Žádné moduly nenalezeny.',
    ],

    'fields' => [
        'name' => 'Název',
        'code' => 'Kód',
        'version' => 'Verze',
        'description' => 'Popis',
    ],

    'permissions' => [
        'view' => 'Zobrazit moduly',
    ],
];
