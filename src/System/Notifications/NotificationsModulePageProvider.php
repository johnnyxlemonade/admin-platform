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

namespace Lemonade\Admin\System\Notifications;

use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Authorization\AuthorizationDelegationPolicy;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\DataGrid\DataGridPrimaryAction;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorRenderContext;
use Lemonade\Admin\Editor\EditorLoaded;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Notification\Models\NotificationModel;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\Contract\ModuleModalEditorPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Notifications\DataGrid\NotificationsDataGrid;
use Lemonade\Admin\System\Notifications\Editor\NotificationsAdminEditorDefinitionFactory;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Creates the management index, editor pages, and their presentation for the target audience
 */
final readonly class NotificationsModulePageProvider implements ModuleIndexPageProviderInterface, ModuleModalEditorPageProviderInterface
{
    /**
     * Configures the DataGrid for management, audience data, and the modal editor definition
     */
    public function __construct(
        private NotificationsDataGrid $grid,
        private TranslatorInterface $translator,
        private CurrentUserProvider $current,
        private NotificationModel $model,
        private AuthorizationDelegationPolicy $delegation,
        private UrlGenerator $urls,
        private NotificationsAdminEditorDefinitionFactory $adminEditorDefinitions,
        private AuthorizationService $authorization,
    ) {}

    public function indexPermission(): string
    {
        return 'system.notifications.view';
    }

    /**
     * Adds the publish action only for an actor with the appropriate management permission
     */
    public function index(string $locale): ModulePage
    {
        $action = $this->authorization->hasPermission('system.notifications.publish')
            ? new DataGridPrimaryAction(
                translationKey: 'notifications.actions.publish',
                icon: AdminIcon::PlusLg,
                href: '#',
                modalUrl: $this->urls->route(name: 'admin.api.modal.create', params: ['module' => 'notifications']),
                modalSize: 'large',
            )
            : null;
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'notifications',
            title: $this->translator->get('notifications.list.title'),
            description: $this->translator->get('notifications.list.description'),
            endpoint: $this->urls->route(name: 'admin.api.datagrid.index', params: ['module' => 'notifications']),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: $action,
            loadingText: $this->translator->get('notifications.list.loading'),
            emptyText: $this->translator->get('notifications.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage(
            view: 'admin::datagrid.index',
            title: $viewModel->title(),
            data: ['dataGrid' => $viewModel, 'locale' => $locale],
        );
    }

    /**
     * Defines a modal definition with delegable roles for the current actor
     */
    public function modalDefinition(EditorLoaded $editor, bool $editing): AdminEditorDefinition
    {
        $notification = $editor->data()['notification'];
        /**
         * @var array<string, mixed> $notification
         */

        return $this->adminEditorDefinitions->modal(
            notification: $notification,
            roles: $this->roles(),
            input: [],
            editing: $editing,
        );
    }

    /**
     * Creates a modal presentation for creating notifications
     */
    public function modalCreate(EditorLoaded $editor, string $locale): ModulePage
    {
        return $this->modalPage($editor, $locale, false);
    }

    /**
     * Presents the modal edit presentation management notification
     */
    public function modalEdit(EditorLoaded $editor, string $locale): ModulePage
    {
        return $this->modalPage($editor, $locale, true);
    }

    /**
     * Builds the modal editor view data for create or edit mode
     */
    private function modalPage(EditorLoaded $editor, string $locale, bool $editing): ModulePage
    {
        $titleKey = $editing ? 'notifications.editor.modal_edit_title' : 'notifications.editor.modal_create_title';
        $descriptionKey = $editing ? 'notifications.editor.modal_edit_description' : 'notifications.editor.modal_create_description';

        return new ModulePage(
            view: 'admin::components.admin-editor-modal',
            title: $this->translator->get($titleKey),
            data: [
                'title' => $this->translator->get($titleKey),
                'titleKey' => $titleKey,
                'description' => $this->translator->get($descriptionKey),
                'descriptionKey' => $descriptionKey,
                'modalId' => 'notifications-modal-editor',
                'submitKey' => $editing ? 'admin.common.save' : 'notifications.actions.publish',
                'adminEditor' => $this->modalDefinition($editor, $editing),
                'adminEditorContext' => new AdminEditorRenderContext(
                    values: $editor->data()['notification'],
                    oldInput: [],
                    errors: [],
                    mode: $editing ? 'edit' : 'create',
                ),
                'locale' => $locale,
            ],
        );
    }

    /**
     * Limits active roles to target roles permitted by the delegation policy
     *
     * @return list<array{id:int,code:string,name:string,is_super_admin:int}>
     */
    private function roles(): array
    {
        $actor = $this->current->currentUser();
        if ($actor === null) {
            return [];
        }

        $roles = $this->model->allActiveRoles();
        $assignable = array_fill_keys($this->delegation->assignableLoadedRoleIds($actor, $roles), true);

        return array_values(array_filter(
            $roles,
            static fn(array $role): bool => isset($assignable[(int) $role['id']]),
        ));
    }
}
