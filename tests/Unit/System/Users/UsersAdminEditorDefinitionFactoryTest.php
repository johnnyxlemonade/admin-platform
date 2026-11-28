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

namespace Lemonade\Admin\Tests\Unit\System\Users;

use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\HiddenField;
use Lemonade\Admin\Editor\AdminEditor\Field\SelectField;
use Lemonade\Admin\Editor\AdminEditor\Field\TextInputField;
use Lemonade\Admin\Editor\AdminEditor\Layout\CustomViewBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\FieldGroupBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;
use Lemonade\Admin\Presentation\AdminFilePresentation;
use Lemonade\Admin\Presentation\AdminFileUploadCollection;
use Lemonade\Admin\Presentation\AdminFileUploadProfilePresentation;
use Lemonade\Admin\Presentation\AdminThumbnail;
use Lemonade\Admin\System\Users\Editor\UsersAdminEditorDefinitionFactory;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Verifies Users management and self-profile editor definitions
 */
final class UsersAdminEditorDefinitionFactoryTest extends TestCase
{
    /**
     * Verifies user creation uses shared transport fields and custom blocks
     */
    public function testCreateDefinitionKeepsTransportStandardFieldsAndCustomBlocks(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: true,
            activeEditable: true,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'create',
        );
        $profileFields = $this->profileFields($editor);

        self::assertSame('/admin/system/users/create', $editor->form()->action());
        self::assertSame('/admin/system/users/ajax', $editor->form()->actionUrl());
        self::assertSame('create', $editor->form()->actionKey());
        self::assertTrue($editor->form()->navigateToEditAfterCreate());
        self::assertTrue($editor->form()->novalidate());
        self::assertNotNull($editor->saveBar());
        self::assertSame('admin.common.save_changes', $editor->saveBar()->primaryAction()->labelKey());
        self::assertSame('admin.common.discard', $editor->saveBar()->secondaryAction()?->labelKey());
        self::assertSame(['basic', 'security'], array_map(static fn($tab): string => $tab->id(), $editor->tabs()));
        self::assertNull($editor->sidebar());
        self::assertInstanceOf(TextInputField::class, $profileFields['email']);
        self::assertInstanceOf(TextInputField::class, $profileFields['phone']);
        $roleField = $this->card($editor, 'access')->blocks()[0];
        self::assertInstanceOf(SelectField::class, $roleField);
        self::assertSame('users::editor.active', $this->customBlock($editor, 'profile', 1)->view());
        self::assertSame('users::editor.password', $this->customBlock($editor, 'password', 0)->view());
        self::assertArrayNotHasKey('version', $profileFields);
    }

    /**
     * Verifies user editing includes versioning, permissions, and avatar context
     */
    public function testEditDefinitionKeepsVersionAndPermissionCustomContext(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: true,
            activeEditable: true,
            activeInput: '1',
            hasActiveInput: true,
            permissionEditable: true,
            hasProtectedAuthority: true,
            mode: 'edit',
            avatarUpload: new AdminFileUploadCollection(
                moduleCode: 'system.users',
                entityId: 7,
                usage: 'thumbnail',
                files: [],
                startUrl: '/admin/files/system.users/thumbnail/7/chunks',
                appendUrlTemplate: '/admin/files/chunks/__upload_id__',
                completeUrlTemplate: '/admin/files/chunks/__upload_id__/complete',
                abortUrlTemplate: '/admin/files/chunks/__upload_id__/abort',
                removeUrlTemplate: '/admin/files/system.users/thumbnail/7/__upload_id__/remove',
                reorderUrl: '/admin/files/system.users/thumbnail/7/reorder',
                renameModalUrlTemplate: '/admin/files/system.users/thumbnail/7/__upload_id__/rename',
                labelKey: 'users.fields.avatar',
                helpKey: 'users.editor.avatar_help',
                editable: true,
                kind: 'image',
                multiple: false,
                sortable: false,
                profile: new AdminFileUploadProfilePresentation(
                    accept: '.jpg',
                    allowedExtensions: ['JPG'],
                    maxBytes: 5242880,
                    maxSizeLabel: '5 MB',
                ),
                presentation: AdminFilePresentation::Avatar,
                fallback: 'AL',
                alt: '',
            ),
        );
        $profileFields = $this->profileFields($editor);
        $permissionBlock = $editor->tabs()[1]->blocks()[0];

        self::assertSame('/admin/system/users/edit/7', $editor->form()->action());
        self::assertSame('/admin/system/users/ajax/7', $editor->form()->actionUrl());
        self::assertSame('save', $editor->form()->actionKey());
        self::assertFalse($editor->form()->navigateToEditAfterCreate());
        self::assertSame(['basic', 'permissions', 'security'], array_map(static fn($tab): string => $tab->id(), $editor->tabs()));
        self::assertSame([], $editor->header()?->metadata());
        self::assertNotNull($editor->saveBar());
        self::assertInstanceOf(HiddenField::class, $profileFields['version']);
        self::assertInstanceOf(CustomViewBlock::class, $permissionBlock);
        self::assertSame('users::editor.permissions', $permissionBlock->view());
        $sidebar = $editor->sidebar();
        self::assertNotNull($sidebar);
        self::assertCount(1, $sidebar->panels());
        self::assertInstanceOf(SectionBlock::class, $sidebar->panels()[0]);
        self::assertSame('summary', $sidebar->panels()[0]->id());
        self::assertInstanceOf(CustomViewBlock::class, $sidebar->panels()[0]->blocks()[0]);
        self::assertSame('users::editor.summary', $sidebar->panels()[0]->blocks()[0]->view());
        self::assertInstanceOf(AdminThumbnail::class, $sidebar->panels()[0]->blocks()[0]->context()['thumbnail']);
        self::assertInstanceOf(AdminFileUploadCollection::class, $sidebar->panels()[0]->blocks()[0]->context()['avatarUpload']);
        self::assertTrue($sidebar->panels()[0]->blocks()[0]->context()['avatarUpload']->singleImage());
    }

    /**
     * Verifies restricted editing hides role assignment and preserves activity state
     */
    public function testRestrictedEditOmitsRoleFieldAndKeepsReadonlyActiveStateInCustomContext(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: false,
            activeEditable: false,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'edit',
        );
        self::assertSame(['profile'], $this->sectionIds($editor->tabs()[0]->blocks()));
        self::assertSame('users::editor.access-info', $this->customBlock($editor, 'mfa', 0)->view());
        self::assertSame([
            'activeEditable' => false,
            'activeValue' => '1',
        ], $this->customBlock($editor, 'profile', 2)->context());
    }

    /**
     * Verifies externally managed identity fields remain read-only
     */
    public function testExternalIdentityKeepsIdpManagedProfileFieldsReadonlyWithoutAutocomplete(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: true,
            activeEditable: true,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: true,
            hasProtectedAuthority: false,
            mode: 'edit',
            hasExternalIdentity: true,
        );
        $fields = $this->profileFields($editor);

        foreach (['first_name', 'last_name', 'email'] as $name) {
            self::assertInstanceOf(TextInputField::class, $fields[$name]);
            self::assertTrue($fields[$name]->isReadonly());
            self::assertSame('off', $fields[$name]->autocompleteValue());
            self::assertFalse($fields[$name]->isDisabled());
        }
        self::assertInstanceOf(TextInputField::class, $fields['phone']);
        self::assertFalse($fields['phone']->isReadonly());
        self::assertNull($fields['phone']->autocompleteValue());
    }

    /**
     * Verifies local identity profile fields remain editable
     */
    public function testLocalProfileFieldsRemainEditableWithoutAutocompleteOverride(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: true,
            activeEditable: true,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: true,
            hasProtectedAuthority: false,
            mode: 'edit',
        );
        $fields = $this->profileFields($editor);

        foreach (['first_name', 'last_name'] as $name) {
            self::assertInstanceOf(TextInputField::class, $fields[$name]);
            self::assertFalse($fields[$name]->isReadonly());
            self::assertNull($fields[$name]->autocompleteValue());
        }
        self::assertInstanceOf(TextInputField::class, $fields['email']);
        self::assertFalse($fields['email']->isReadonly());
        self::assertSame('username', $fields['email']->autocompleteValue());
    }

    /**
     * Verifies self-management exposes only the personal MFA modal
     */
    public function testSelfUserReceivesOnlyTheOwnMfaModalAction(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: [],
            permissionGroups: [],
            roleEditable: false,
            activeEditable: false,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'edit',
            isSelf: true,
            canResetMfa: false,
        );

        self::assertSame([
            'hasProtectedAuthority' => false,
            'isSelf' => true,
            'mfaActive' => false,
            'canResetMfa' => false,
            'mfaModalUrl' => '/admin/mfa/modal',
            'mfaResetUrl' => '/admin/system/users/ajax/7',
        ], $this->customBlock($editor, 'mfa', 0)->context());
    }

    /**
     * Verifies self-profile transport omits management-only controls
     */
    public function testProfileDefinitionUsesCanonicalSelfServiceUrlsAndHidesManagementControls(): void
    {
        $editor = $this->factory()->create(
            user: $this->user(),
            roleOptions: ['editor' => 'Editor'],
            permissionGroups: $this->permissionGroups(),
            roleEditable: false,
            activeEditable: false,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'edit',
            isSelf: true,
            canResetMfa: false,
            profileContext: true,
        );
        $profileFields = $this->profileFields($editor);

        self::assertSame('/admin/system/users/profile', $editor->form()->action());
        self::assertSame('/admin/system/users/profile/ajax', $editor->form()->actionUrl());
        self::assertSame('users-profile-form', $editor->form()->id());
        self::assertSame(['basic'], array_map(static fn($tab): string => $tab->id(), $editor->tabs()));
        self::assertNull($editor->header());
        self::assertNull($editor->sidebar());
        self::assertInstanceOf(HiddenField::class, $profileFields['version']);
        self::assertInstanceOf(HiddenField::class, $profileFields['active']);
        self::assertSame(['profile'], $this->sectionIds($editor->tabs()[0]->blocks()));
    }

    /**
     * Verifies MFA reset is available only for an authorized active credential
     */
    public function testOtherUserExposesResetOnlyForAnAuthorizedActiveCredential(): void
    {
        $activeUser = $this->user() + ['mfa_active' => 1];
        $authorized = $this->factory()->create(
            user: $activeUser,
            roleOptions: [],
            permissionGroups: [],
            roleEditable: false,
            activeEditable: false,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'edit',
            canResetMfa: true,
        );
        $withoutCredential = $this->factory()->create(
            user: $this->user(),
            roleOptions: [],
            permissionGroups: [],
            roleEditable: false,
            activeEditable: false,
            activeInput: null,
            hasActiveInput: false,
            permissionEditable: false,
            hasProtectedAuthority: false,
            mode: 'edit',
            canResetMfa: false,
        );

        self::assertTrue($this->customBlock($authorized, 'mfa', 0)->context()['canResetMfa']);
        self::assertTrue($this->customBlock($authorized, 'mfa', 0)->context()['mfaActive']);
        self::assertFalse($this->customBlock($withoutCredential, 'mfa', 0)->context()['canResetMfa']);
        self::assertFalse($this->customBlock($withoutCredential, 'mfa', 0)->context()['mfaActive']);
    }

    /**
     * Returns profile fields indexed by field name
     *
     * @return array<string, \Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition>
     */
    private function profileFields(AdminEditorDefinition $editor): array
    {
        $card = $this->card($editor, 'profile');
        $fields = [];

        foreach ($card->blocks() as $block) {
            if ($block instanceof \Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition) {
                $fields[$block->name()] = $block;

                continue;
            }

            if (!$block instanceof FieldGroupBlock) {
                continue;
            }

            foreach ($block->columns() as $column) {
                $field = $column->field();
                self::assertInstanceOf(\Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition::class, $field);
                $fields[$field->name()] = $field;
            }
        }

        return $fields;
    }

    /**
     * Returns one editor section by identifier
     */
    private function card(AdminEditorDefinition $editor, string $id): SectionBlock
    {
        foreach ($editor->tabs() as $tab) {
            foreach ($tab->blocks() as $block) {
                if ($block instanceof SectionBlock && $block->id() === $id) {
                    return $block;
                }
            }
        }

        self::fail(sprintf('Missing %s card.', $id));
    }

    /**
     * Returns section identifiers from a block collection
     *
     * @param list<mixed> $blocks
     * @return list<string>
     */
    private function sectionIds(array $blocks): array
    {
        return array_values(array_map(
            static fn(SectionBlock $block): string => $block->id(),
            array_filter($blocks, static fn(mixed $block): bool => $block instanceof SectionBlock),
        ));
    }

    /**
     * Returns a custom view block from one editor section
     */
    private function customBlock(AdminEditorDefinition $editor, string $cardId, int $index): CustomViewBlock
    {
        $block = $this->card($editor, $cardId)->blocks()[$index];
        self::assertInstanceOf(CustomViewBlock::class, $block);

        return $block;
    }

    /**
     * Returns a representative user record
     *
     * @return array<string, mixed>
     */
    private function user(): array
    {
        return [
            'id' => 7,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.test',
            'phone' => null,
            'active' => 1,
            'version' => 3,
            'created_at' => '2026-01-02 03:04:05',
            'last_login_at' => '2026-02-03 04:05:06',
        ];
    }

    /**
     * Returns representative permission groups
     *
     * @return list<array<string, mixed>>
     */
    private function permissionGroups(): array
    {
        return [[
            'moduleCode' => 'system.users',
            'permissions' => [['code' => 'system.users.view', 'state' => 'inherited_allow']],
        ]];
    }

    /**
     * Creates the editor factory with canonical named routes
     */
    private function factory(): UsersAdminEditorDefinitionFactory
    {
        $router = new Router();
        $router->getNamed('admin.dashboard', '/admin', ControllerAction::for('TestController', 'dashboard'));
        $router->getNamed('admin.system.module.index', '/admin/system/{module}', ControllerAction::for('TestController', 'index'));
        $router->getNamed('admin.system.users.profile', '/admin/system/users/profile', ControllerAction::for('TestController', 'profile'));
        $router->postNamed('admin.system.users.profile.ajax', '/admin/system/users/profile/ajax', ControllerAction::for('TestController', 'ajax'));
        $router->getNamed('admin.system.module.create', '/admin/system/{module}/create', ControllerAction::for('TestController', 'create'));
        $router->getNamed('admin.system.module.edit', '/admin/system/{module}/edit/{id}', ControllerAction::for('TestController', 'edit'));
        $router->postNamed('admin.system.module.ajax.create', '/admin/system/{module}/ajax', ControllerAction::for('TestController', 'create'));
        $router->postNamed('admin.system.module.ajax.entity', '/admin/system/{module}/ajax/{id}', ControllerAction::for('TestController', 'entity'));
        $router->getNamed('admin.mfa.modal', '/admin/mfa/modal', ControllerAction::for('TestController', 'modal'));
        $router->postNamed('admin.users.avatar.upload', '/admin/users/edit/{id}/avatar', ControllerAction::for('TestController', 'upload'));
        $router->postNamed('admin.users.avatar.delete', '/admin/users/edit/{id}/avatar/delete', ControllerAction::for('TestController', 'delete'));

        return new UsersAdminEditorDefinitionFactory(urls: new UrlGenerator(router: $router));
    }
}
