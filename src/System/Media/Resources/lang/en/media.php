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
        'name' => 'Media',
        'description' => 'Manage uploaded files and media.',
    ],

    'permissions' => [
        'view' => 'View media',
        'edit' => 'Edit file details',
    ],

    'list' => [
        'title' => 'Media',
        'description' => 'Overview of files stored in the system.',
        'search' => 'Search media…',
        'loading' => 'Loading media…',
        'empty' => 'There are no files yet.',
        'all' => 'All',
        'image' => 'Images',
        'document' => 'Documents',
        'video' => 'Videos',
        'other' => 'Other',
    ],

    'fields' => [
        'file' => 'File',
        'type' => 'Type',
        'size_dimensions' => 'Size / dimensions',
        'owner_usage' => 'Owner / usage',
        'created_at' => 'Uploaded at',
    ],

    'filters' => [
        'module' => 'Module',
        'all_modules' => 'All modules',
    ],
];
