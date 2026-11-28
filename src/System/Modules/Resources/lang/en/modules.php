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
        'name' => 'Modules',
        'description' => 'Overview of modules available in the Composer installation.',
    ],

    'widgets' => [
        'active' => [
            'title' => 'Available modules',
            'description' => 'Overview of modules available in the administration.',
            'empty' => 'No modules are available for your account.',
            'groups' => [
                'system' => 'System modules',
                'modules' => 'CMS modules',
                'content-types' => 'Custom content types',
            ],
        ],
    ],

    'list' => [
        'title' => 'Modules',
        'description' => 'Modules available in the current Composer installation.',
        'all' => 'All',
        'search' => 'Search modules',
        'loading' => 'Loading modules…',
        'empty' => 'No modules found.',
    ],

    'fields' => [
        'name' => 'Name',
        'code' => 'Code',
        'version' => 'Version',
        'description' => 'Description',
    ],

    'permissions' => [
        'view' => 'View modules',
    ],
];
