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
        'description' => 'Review important events and sign-ins.',
    ],

    'list' => [
        'title' => 'Audit Log',
        'description' => 'Review the history of important administration changes.',
        'empty' => 'No audit events have been recorded yet.',
        'loading' => 'Loading audit log…',
    ],

    'fields' => [
        'created_at' => 'Time',
        'actor' => 'Who',
        'action' => 'Action',
        'module' => 'Module',
        'entity' => 'Entity',
    ],

    'filters' => [
        'module' => 'Module',
        'all_modules' => 'All modules',
    ],

    'actor' => [
        'system' => 'System',
        'external' => 'External identity',
        'anonymous' => 'Anonymous visitor',
        'unknown' => 'Unknown user #{id}',
    ],

    'permissions' => [
        'view' => 'View audit log',
    ],

    'widgets' => [
        'recent' => [
            'title' => 'Recent audit events',
            'description' => 'Most recent changes recorded in administration.',
            'empty' => 'No activity has been recorded yet.',
            'view_all' => 'View audit log',
        ],
        'my_logins' => [
            'title' => 'My logins',
            'empty' => 'No logins yet',
            'methods' => [
                'local' => 'Local',
                'oidc' => 'OIDC',
                'unknown' => 'Unknown',
            ],
        ],
    ],
];
