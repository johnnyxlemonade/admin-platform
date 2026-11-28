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

namespace Lemonade\Admin\System\Users\Editor;

use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorActionDefinition;
use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorSaveBarDefinition;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorBuilder;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\Field;
use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderDefinition;
use Lemonade\Admin\Editor\AdminEditor\Layout\AdminEditorSidebarDefinition;
use Lemonade\Admin\Editor\AdminEditor\Layout\AdminEditorTab;
use Lemonade\Admin\Editor\AdminEditor\Layout\CustomViewBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldColumn;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldGroupBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;
use Lemonade\Admin\Presentation\AdminFileUploadCollection;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Builds the full-page Users management editor and the basic self-profile form
 */
final readonly class UsersAdminEditorDefinitionFactory
{
    /**
     * Creates the factory with named-route generation for editor forms
     */
    public function __construct(private UrlGenerator $urls) {}

    /**
     * Creates an editor definition whose read-only flags remain presentation hints
     *
     * @param array<string, mixed> $user
     * @param array<int|string, string> $roleOptions
     * @param list<array<string, mixed>> $permissionGroups
     */
    public function create(
        array $user,
        array $roleOptions,
        array $permissionGroups,
        bool $roleEditable,
        bool $activeEditable,
        mixed $activeInput,
        bool $hasActiveInput,
        bool $permissionEditable,
        bool $hasProtectedAuthority,
        string $mode,
        bool $hasExternalIdentity = false,
        ?AdminFileUploadCollection $avatarUpload = null,
        bool $isSelf = false,
        bool $canResetMfa = false,
        bool $profileContext = false,
    ): AdminEditorDefinition {
        $isCreate = $mode === 'create';
        $activeValue = $activeEditable && $hasActiveInput && (string) $activeInput === '1'
            ? '1'
            : ((int) ($user['active'] ?? 0) === 1 ? '1' : '0');
        $titleKey = $isCreate ? 'users.editor.create_title' : 'users.editor.title';
        $descriptionKey = $isCreate ? 'users.editor.create_description' : 'users.editor.description';
        $indexUrl = $profileContext
            ? $this->urls->route(name: 'admin.dashboard')
            : $this->urls->route(name: 'admin.system.module.index', params: ['module' => 'users']);

        if ($profileContext) {
            $formAction = $this->urls->route(name: 'admin.system.users.profile');
            $actionUrl = $this->urls->route(name: 'admin.system.users.profile.ajax');
        } elseif ($isCreate) {
            $formAction = $this->urls->route(name: 'admin.system.module.create', params: ['module' => 'users']);
            $actionUrl = $this->urls->route(name: 'admin.system.module.ajax.create', params: ['module' => 'users']);
        } else {
            $formAction = $this->urls->route(name: 'admin.system.module.edit', params: ['module' => 'users', 'id' => (int) $user['id']]);
            $actionUrl = $this->urls->route(name: 'admin.system.module.ajax.entity', params: ['module' => 'users', 'id' => (int) $user['id']]);
        }

        $headerMetadata = [];

        $roleFields = [];

        if ($isCreate || $roleEditable) {
            $roleFields[] = Field::select(
                name: 'role',
                labelKey: 'users.fields.role',
            )
                ->required()
                ->options(['' => ''] + $roleOptions)
                ->optionLabelKeys(['' => 'users.editor.role_placeholder'])
                ->attributes([
                    'data-lemonade-permission-role' => true,
                    'data-lemonade-option-source' => 'static',
                ]);
        }

        $profileBlocks = [
            ...($hasExternalIdentity ? [new CustomViewBlock(
                view: 'users::editor.external-profile-info',
                context: [],
            )] : []),
            new FieldGroupBlock([
                new FieldColumn(
                    field: Field::text(
                        name: 'first_name',
                        labelKey: 'users.fields.first_name',
                    )->required()->readonly($hasExternalIdentity)->autocomplete($hasExternalIdentity ? 'off' : null),
                    md: 6,
                ),
                new FieldColumn(
                    field: Field::text(
                        name: 'last_name',
                        labelKey: 'users.fields.last_name',
                    )->required()->readonly($hasExternalIdentity)->autocomplete($hasExternalIdentity ? 'off' : null),
                    md: 6,
                ),
                new FieldColumn(
                    field: Field::email(
                        name: 'email',
                        labelKey: 'users.fields.email',
                    )->required()->readonly($hasExternalIdentity)->autocomplete($hasExternalIdentity ? 'off' : 'username'),
                    md: 6,
                ),
                new FieldColumn(
                    field: Field::tel(
                        name: 'phone',
                        labelKey: 'users.fields.phone',
                    ),
                    md: 6,
                ),
            ]),
            ...($profileContext ? [] : [new CustomViewBlock(
                view: 'users::editor.active',
                context: [
                    'activeEditable' => $activeEditable,
                    'activeValue' => $activeValue,
                ],
            )]),
        ];

        if (!$isCreate) {
            array_unshift($profileBlocks, Field::hidden('version')
                ->attributes([
                    'data-lemonade-editor-version' => true,
                    'data-lemonade-editor-version-value' => (string) ((int) ($user['version'] ?? 1)),
                ]));
        }

        if ($profileContext) {
            $profileBlocks[] = Field::hidden('active')->defaultValue('1');
        }

        $basicBlocks = [
            new SectionBlock(
                id: 'profile',
                blocks: $profileBlocks,
                title: '',
                titleKey: 'users.editor.sections.profile',
                description: '',
                descriptionKey: 'users.editor.sections.profile_help',
            ),
        ];

        if ($roleFields !== []) {
            $basicBlocks[] = new SectionBlock(
                id: 'access',
                blocks: $roleFields,
                title: '',
                titleKey: 'users.editor.sections.access',
                description: '',
                descriptionKey: 'users.editor.roles_help',
            );
        }

        $securityBlocks = [];

        if (!$profileContext && !$hasExternalIdentity) {
            $securityBlocks[] = new SectionBlock(
                id: 'password',
                blocks: [
                    new CustomViewBlock(
                        view: 'users::editor.password',
                        context: ['isCreate' => $isCreate],
                    ),
                ],
                title: '',
                titleKey: 'users.editor.sections.security',
                description: '',
                descriptionKey: 'users.editor.sections.security_help',
            );
        }

        if (!$isCreate && !$profileContext) {
            $securityBlocks[] = new SectionBlock(
                id: 'mfa',
                blocks: [
                    new CustomViewBlock(
                        view: 'users::editor.access-info',
                        context: [
                            'hasProtectedAuthority' => $hasProtectedAuthority,
                            'isSelf' => $isSelf,
                            'mfaActive' => (int) ($user['mfa_active'] ?? 0) === 1,
                            'canResetMfa' => $canResetMfa,
                            'mfaModalUrl' => $this->urls->route(name: 'admin.mfa.modal'),
                            'mfaResetUrl' => $actionUrl,
                        ],
                    ),
                ],
                title: '',
                titleKey: 'users.editor.two_factor',
                description: '',
                descriptionKey: 'users.editor.sections.two_factor_help',
            );
        }

        $builder = AdminEditorBuilder::create('system.users')
            ->form(new AdminActionFormDefinition(
                id: $profileContext ? 'users-profile-form' : 'users-editor-form',
                action: $formAction,
                actionUrl: $actionUrl,
                actionKey: $isCreate ? 'create' : 'save',
                novalidate: true,
                navigateToEditAfterCreate: $isCreate,
            ));

        if (!$profileContext) {
            $builder->header(new AdminEditorHeaderDefinition(
                title: '',
                titleKey: $titleKey,
                description: '',
                descriptionKey: $descriptionKey,
                breadcrumbs: [
                    ['label' => '', 'labelKey' => 'users.module.name', 'href' => $indexUrl],
                    ['label' => '', 'labelKey' => $titleKey, 'current' => true],
                ],
                actions: [
                    new AdminEditorActionDefinition(label: '', labelKey: 'admin.common.back', href: $indexUrl),
                    new AdminEditorActionDefinition(label: '', labelKey: 'admin.common.save', submit: true, primary: true),
                ],
                metadata: $headerMetadata,
            ));
        }

        $builder->saveBar(new AdminEditorSaveBarDefinition(
            primaryAction: new AdminEditorActionDefinition(
                label: '',
                labelKey: 'admin.common.save_changes',
                submit: true,
                primary: true,
            ),
            secondaryAction: new AdminEditorActionDefinition(label: '', labelKey: 'admin.common.discard'),
            titleKey: 'admin.editor.unsaved_changes',
            descriptionKey: 'admin.editor.unsaved_changes_help',
        ))
            ->tab(new AdminEditorTab(
                id: 'basic',
                label: '',
                blocks: $basicBlocks,
                labelKey: 'users.editor.tabs.basic',
                default: true,
            ));

        if (!$isCreate && !$profileContext) {
            $builder->tab(new AdminEditorTab(
                id: 'permissions',
                label: '',
                blocks: [
                    new CustomViewBlock(
                        view: 'users::editor.permissions',
                        context: [
                            'permissionGroups' => $permissionGroups,
                            'permissionEditable' => $permissionEditable,
                            'hasProtectedAuthority' => $hasProtectedAuthority,
                            'actionUrl' => $actionUrl,
                        ],
                    ),
                ],
                labelKey: 'users.editor.tabs.permissions',
            ));
        }

        if ($securityBlocks !== []) {
            $builder->tab(new AdminEditorTab(
                id: 'security',
                label: '',
                blocks: $securityBlocks,
                labelKey: 'users.editor.tabs.security',
            ));
        }

        if (!$isCreate && !$profileContext) {
            $builder->sidebar(new AdminEditorSidebarDefinition([
                new SectionBlock(
                    id: 'summary',
                    blocks: [
                        new CustomViewBlock(
                            view: 'users::editor.summary',
                            context: [
                                'user' => $user,
                                'thumbnail' => $avatarUpload?->thumbnail(),
                                'avatarUpload' => $avatarUpload,
                            ],
                        ),
                    ],
                ),
            ]));
        }

        return $builder->build();
    }
}
