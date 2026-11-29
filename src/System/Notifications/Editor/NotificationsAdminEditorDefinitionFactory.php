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

namespace Lemonade\Admin\System\Notifications\Editor;

use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorBuilder;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\Field;
use Lemonade\Admin\Editor\AdminEditor\Layout\CustomViewBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldColumn;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldGroupBlock;
use Lemonade\Admin\Notification\NotificationType;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Creates a modal AdminEditor for managing content and publication of announcements
 */
final readonly class NotificationsAdminEditorDefinitionFactory
{
    /**
     * Sets the URL generator for the shared modal transport
     */
    public function __construct(private readonly UrlGenerator $urls) {}

    /**
     * Creates or edits a form with content and a specified target audience
     *
     * @param array<string, mixed> $notification
     * @param list<array{id:int,code:string,name:string,is_super_admin:int}> $roles
     * @param array<string, mixed> $input
     */
    public function modal(array $notification, array $roles, array $input, bool $editing): AdminEditorDefinition
    {
        $id = (int) ($notification['id'] ?? 0);
        $formAction = $editing
            ? $this->urls->route(name: 'admin.system.module.edit', params: ['module' => 'notifications', 'id' => $id])
            : $this->urls->route(name: 'admin.system.module.create', params: ['module' => 'notifications']);
        $actionUrl = $editing
            ? $this->urls->route(name: 'admin.system.module.ajax.entity', params: ['module' => 'notifications', 'id' => $id])
            : $this->urls->route(name: 'admin.system.module.ajax.create', params: ['module' => 'notifications']);

        return AdminEditorBuilder::create('system.notifications.modal')
            ->form(new AdminActionFormDefinition(
                id: 'notifications-modal-editor-form',
                action: $formAction,
                actionUrl: $actionUrl,
                actionKey: $editing ? 'save' : 'create',
                novalidate: true,
            ))
            ->block(new FieldGroupBlock([
                new FieldColumn(
                    field: Field::select(name: 'type', labelKey: 'notifications.fields.type')
                            ->options($this->typeOptions())
                            ->optionLabelKeys($this->typeLabelKeys())
                            ->attributes(['data-lemonade-option-source' => 'static'])
                            ->required(),
                    md: 4,
                ),
                new FieldColumn(
                    field: Field::text(name: 'title', labelKey: 'notifications.fields.title')
                            ->attributes(['maxlength' => '180'])
                            ->required(),
                    md: 8,
                ),
            ]))
            ->block(
                Field::textarea(name: 'message', labelKey: 'notifications.fields.message')
                    ->attributes(['maxlength' => '1000'])
                    ->required(),
            )
            ->block(new CustomViewBlock(
                view: 'notifications::editor.audience',
                context: [
                    'notification' => $notification,
                    'roles' => $roles,
                    'input' => $input,
                    'selectedUsers' => $notification['audience_users'] ?? [],
                ],
            ))
            ->build();
    }

    /**
     * Composes type options from the canonical enum
     *
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        $options = [];
        foreach (NotificationType::cases() as $type) {
            $options[$type->value] = '';
        }

        return $options;
    }

    /**
     * Assigns localization keys to types
     *
     * @return array<string, string>
     */
    private function typeLabelKeys(): array
    {
        $keys = [];
        foreach (NotificationType::cases() as $type) {
            $keys[$type->value] = 'notifications.types.' . $type->value;
        }

        return $keys;
    }
}
