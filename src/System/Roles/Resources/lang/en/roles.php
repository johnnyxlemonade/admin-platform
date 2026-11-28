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
            'created' => 'Role created',
            'updated' => 'Role updated',
            'permissions_changed' => 'Role permissions changed',
            'deleted' => 'Role deleted',
            'restored' => 'Role restored',
        ],
    ],

    'module' => [
        'name' => 'Roles and permissions',
        'description' => 'Manage roles and their permissions.',
    ],

    'list' => [
        'title' => 'Roles and permissions',
        'description' => 'Manage reusable permission presets.',
        'active' => 'Active',
        'deleted' => 'Deleted',
        'search' => 'Search roles',
        'loading' => 'Loading roles…',
        'empty' => 'No roles found.',
    ],

    'fields' => [
        'code' => 'Code',
        'name' => 'Name',
        'description' => 'Description',
        'permissions' => 'Permissions',
        'users' => 'Assigned users',
    ],

    'actions' => [
        'create' => 'Create role',
        'delete' => 'Delete role',
        'deleted' => 'Role deleted',
        'restore' => 'Restore role',
        'restored' => 'Role restored',
    ],

    'permissions' => [
        'view' => 'View roles and permissions',
        'create' => 'Create roles',
        'edit' => 'Edit roles',
        'delete' => 'Delete roles',
        'restore' => 'Restore deleted roles',
    ],

    'editor' => [
        'title' => 'Edit role',
        'create_title' => 'Create role',
        'description' => 'Change the role details and permission set.',
        'create_description' => 'Create a reusable permission preset.',
        'code_read_only' => 'Role codes are stable and cannot be changed.',
        'tabs' => [
            'basic' => 'Details',
            'permissions' => 'Permissions',
        ],
        'sections' => [
            'details' => 'Details',
            'details_help' => 'Role name, code and description',
            'permissions' => 'Permissions',
        ],
        'permissions_help' => 'Select permissions from the registered permission catalog.',
        'permission_count_label' => 'Selected permissions',
        'permission_select_all' => 'All permissions',
        'saved' => 'Role saved',
        'created' => 'Role created',
        'root_protected' => 'The root role is protected and always has all permissions.',
    ],

    'confirm' => [
        'delete' => 'Delete this role?',
        'restore' => 'Restore this role?',
    ],

    'validation' => [
        'code' => 'Role code must be unique and use lowercase letters, digits, dots, underscores or hyphens.',
        'code_required' => 'Role code is required.',
        'code_invalid' => 'Role code can be at most 100 characters.',
        'name_required' => 'Role name is required.',
        'name_invalid' => 'Role name is too long.',
        'name_taken' => 'Role name is already in use.',
        'description_invalid' => 'Description is too long.',
        'permissions' => 'Permissions must come from the permission catalog.',
        'permission_not_delegable' => 'You cannot add a permission that you do not have.',
        'cannot_remove_own_edit_permission' => 'You cannot remove your effective permission to edit roles.',
        'root_protected' => 'The root role cannot be edited.',
        'system_protected' => 'System roles cannot be deleted.',
        'role_not_deleted' => 'Role is not deleted.',
    ],
];
