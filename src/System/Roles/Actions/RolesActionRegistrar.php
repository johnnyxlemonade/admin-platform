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

namespace Lemonade\Admin\System\Roles\Actions;

use Lemonade\Admin\Action\ModuleActionDefinition;
use Lemonade\Admin\Action\ModuleActionRegistry;
use Lemonade\Admin\Action\Presentation\ConfirmationDefinition;

/**
 * Registers a CRUD action transport with separate management permissions role
 */
final readonly class RolesActionRegistrar
{
    public const string SAVE_HANDLER = 'admin.system.roles.action.save';
    public const string CREATE_HANDLER = 'admin.system.roles.action.create';

    /**
     * Configures role and action transport handlers
     */
    public function __construct(private ModuleActionRegistry $actions) {}

    /**
     * Connects the create, save, delete, and restore actions with their respective permissions
     */
    public function register(): void
    {
        $this->actions->register('system.roles', new ModuleActionDefinition('save', 'system.roles.edit', 'admin.common.save'), self::SAVE_HANDLER);
        $this->actions->register('system.roles', new ModuleActionDefinition('create', 'system.roles.create', 'roles.actions.create', null, true), self::CREATE_HANDLER);
        $this->actions->register('system.roles', new ModuleActionDefinition('delete', 'system.roles.delete', 'roles.actions.delete', new ConfirmationDefinition('roles.confirm.delete'), true), RolesDeleteAction::class);
        $this->actions->register('system.roles', new ModuleActionDefinition('restore', 'system.roles.restore', 'roles.actions.restore', new ConfirmationDefinition('roles.confirm.restore'), true), RolesRestoreAction::class);
    }
}
