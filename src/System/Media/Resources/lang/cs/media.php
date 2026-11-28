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
        'name' => 'Média',
        'description' => 'Správa nahraných souborů a médií.',
    ],

    'permissions' => [
        'view' => 'Zobrazit média',
        'edit' => 'Upravit údaje souborů',
    ],

    'list' => [
        'title' => 'Média',
        'description' => 'Přehled souborů uložených v systému.',
        'search' => 'Hledat v médiích…',
        'loading' => 'Načítání médií…',
        'empty' => 'Nejsou zde žádné soubory.',
        'all' => 'Vše',
        'image' => 'Obrázky',
        'document' => 'Dokumenty',
        'video' => 'Videa',
        'other' => 'Ostatní',
    ],

    'fields' => [
        'file' => 'Soubor',
        'type' => 'Typ',
        'size_dimensions' => 'Velikost / rozměry',
        'owner_usage' => 'Vlastník / použití',
        'created_at' => 'Nahráno',
    ],

    'filters' => [
        'module' => 'Modul',
        'all_modules' => 'Všechny moduly',
    ],
];
