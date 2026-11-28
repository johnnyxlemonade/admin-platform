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
        'name' => 'Audit',
        'description' => 'Přehled důležitých událostí a přihlášení.',
    ],

    'list' => [
        'title' => 'Auditní log',
        'description' => 'Prohlížejte historii důležitých změn v administraci.',
        'empty' => 'Zatím nebyla zaznamenána žádná auditní událost.',
        'loading' => 'Načítání auditního logu…',
    ],

    'fields' => [
        'created_at' => 'Čas',
        'actor' => 'Kdo',
        'action' => 'Akce',
        'module' => 'Modul',
        'entity' => 'Entita',
    ],

    'filters' => [
        'module' => 'Modul',
        'all_modules' => 'Všechny moduly',
    ],

    'actor' => [
        'system' => 'Systém',
        'external' => 'Externí identita',
        'anonymous' => 'Anonymní návštěvník',
        'unknown' => 'Neznámý uživatel #{id}',
    ],

    'permissions' => [
        'view' => 'Zobrazit auditní log',
    ],

    'widgets' => [
        'recent' => [
            'title' => 'Poslední události auditu',
            'description' => 'Nejnovější změny zaznamenané v administraci.',
            'empty' => 'Zatím nejsou zaznamenané žádné aktivity.',
            'view_all' => 'Zobrazit Auditní log',
        ],
        'my_logins' => [
            'title' => 'Moje přihlášení',
            'empty' => 'Zatím žádná přihlášení',
            'methods' => [
                'local' => 'Lokální',
                'oidc' => 'OIDC',
                'unknown' => 'Neznámá',
            ],
        ],
    ],
];
