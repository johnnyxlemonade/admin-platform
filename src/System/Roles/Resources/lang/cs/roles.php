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
    'audit' => [
        'events' => [
            'created' => 'Role vytvořena',
            'updated' => 'Role upravena',
            'permissions_changed' => 'Oprávnění role změněna',
            'deleted' => 'Role smazána',
            'restored' => 'Role obnovena',
        ],
    ],

    'module' => [
        'name' => 'Role a oprávnění',
        'description' => 'Správa rolí a jejich oprávnění.',
    ],

    'list' => [
        'title' => 'Role a oprávnění',
        'description' => 'Správa znovupoužitelných sad oprávnění.',
        'active' => 'Aktivní',
        'deleted' => 'Smazané',
        'search' => 'Hledat role',
        'loading' => 'Načítání rolí…',
        'empty' => 'Žádné role nenalezeny.',
    ],

    'fields' => [
        'code' => 'Kód',
        'name' => 'Název',
        'description' => 'Popis',
        'permissions' => 'Oprávnění',
        'users' => 'Přiřazení uživatelé',
    ],

    'actions' => [
        'create' => 'Vytvořit roli',
        'delete' => 'Smazat roli',
        'deleted' => 'Role smazána',
        'restore' => 'Obnovit roli',
        'restored' => 'Role obnovena',
    ],

    'permissions' => [
        'view' => 'Zobrazit role a oprávnění',
        'create' => 'Vytvářet role',
        'edit' => 'Upravovat role',
        'delete' => 'Odstraňovat role',
        'restore' => 'Obnovovat smazané role',
    ],

    'editor' => [
        'title' => 'Upravit roli',
        'create_title' => 'Vytvořit roli',
        'description' => 'Upravte detaily role a sadu oprávnění.',
        'create_description' => 'Vytvořte znovupoužitelnou sadu oprávnění.',
        'code_read_only' => 'Kódy rolí jsou stabilní a nelze změnit.',
        'tabs' => [
            'basic' => 'Detaily',
            'permissions' => 'Oprávnění',
        ],
        'sections' => [
            'details' => 'Detaily role',
            'details_help' => 'Název, kód a popis role',
            'permissions' => 'Oprávnění',
        ],
        'permissions_help' => 'Vyberte oprávnění z registrovaného katalogu oprávnění.',
        'permission_count_label' => 'Vybraná oprávnění',
        'permission_select_all' => 'Všechna oprávnění',
        'saved' => 'Role uložena',
        'created' => 'Role vytvořena',
        'root_protected' => 'Role root je chráněná a má vždy všechna oprávnění.',
    ],

    'confirm' => [
        'delete' => 'Smazat tuto roli?',
        'restore' => 'Obnovit tuto roli?',
    ],

    'validation' => [
        'code' => 'Kód role musí být unikátní a obsahovat malá písmena, číslice, tečky, podtržítka nebo pomlčky.',
        'code_required' => 'Kód role je povinný.',
        'code_invalid' => 'Kód role může mít nejvýše 100 znaků.',
        'name_required' => 'Název role je povinný.',
        'name_invalid' => 'Název role je příliš dlouhý.',
        'name_taken' => 'Název role je již použitý.',
        'description_invalid' => 'Popis je příliš dlouhý.',
        'permissions' => 'Oprávnění musí pocházet z katalogu.',
        'permission_not_delegable' => 'Nemůžete přidat oprávnění, které sami nemáte.',
        'cannot_remove_own_edit_permission' => 'Nemůžete si odebrat efektivní oprávnění upravovat role.',
        'root_protected' => 'Role root nelze upravovat.',
        'system_protected' => 'Systémové role nelze smazat.',
        'role_not_deleted' => 'Role není smazaná.',
    ],
];
