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

namespace Lemonade\Admin\System\Roles;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\DataGrid\DataGridPrimaryAction;
use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorRenderContext;
use Lemonade\Admin\Editor\EditorLoaded;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Page\Contract\ModuleEditorPageProviderInterface;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Roles\DataGrid\RolesDataGrid;
use Lemonade\Admin\System\Roles\Editor\RolesAdminEditorDefinitionFactory;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Creates an index and a full-page editor for the presentation module role
 */
final readonly class RolesModulePageProvider implements ModuleIndexPageProviderInterface, ModuleEditorPageProviderInterface
{
    /**
     * Sets the page role dependencies
     */
    public function __construct(
        private RolesDataGrid $grid,
        private TranslatorInterface $translator,
        private AuthorizationService $authorization,
        private RolesAdminEditorDefinitionFactory $adminEditorDefinitions,
        private UrlGenerator $urls,
    ) {}

    /**
     * Determines the permission required to open the role index
     */
    public function indexPermission(): string
    {
        return 'system.roles.view';
    }

    /**
     * Builds a DataGrid page with a create action whose visibility does not grant permission to execute it
     */
    public function index(string $locale): ModulePage
    {
        $action = $this->authorization->hasPermission('system.roles.create')
            ? new DataGridPrimaryAction(
                translationKey: 'roles.actions.create',
                icon: AdminIcon::PlusLg,
                href: $this->urls->route(name: 'admin.system.module.create', params: ['module' => 'roles']),
            )
            : null;
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'roles',
            title: $this->translator->get('roles.list.title'),
            description: $this->translator->get('roles.list.description'),
            endpoint: $this->urls->route(name: 'admin.api.datagrid.index', params: ['module' => 'roles']),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: $action,
            loadingText: $this->translator->get('roles.list.loading'),
            emptyText: $this->translator->get('roles.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage(
            view: 'admin::datagrid.index',
            title: $viewModel->title(),
            data: ['dataGrid' => $viewModel, 'locale' => $locale],
        );
    }

    /**
     * Creates a full-page editor variant for a role
     *
     * @param array<string,string> $errors
     * @param array<string,mixed> $input
     * @param array<string,mixed> $query
     */
    public function create(EditorLoaded $editor, array $errors, array $input, string $locale, array $query = []): ModulePage
    {
        return $this->form(editor: $editor, errors: $errors, input: $input, locale: $locale, mode: 'create');
    }

    /**
     * Creates a full-page editor variant for a role
     *
     * @param array<string,string> $errors
     * @param array<string,mixed> $input
     * @param array<string,mixed> $query
     */
    public function editor(EditorLoaded $editor, array $errors, array $input, string $locale, array $query = []): ModulePage
    {
        return $this->form(editor: $editor, errors: $errors, input: $input, locale: $locale, mode: 'edit');
    }

    /**
     * Constructs the editor page from loaded data and presentation flags
     *
     * @param array<string,string> $errors
     * @param array<string,mixed> $input
     */
    private function form(EditorLoaded $editor, array $errors, array $input, string $locale, string $mode): ModulePage
    {
        $titleKey = $mode === 'create' ? 'roles.editor.create_title' : 'roles.editor.title';
        $editorData = $editor->data();
        $role = $editorData['role'];
        $rootProtected = ($editorData['rootProtected'] ?? false) === true;

        return new ModulePage(
            view: 'roles::editor',
            title: $this->translator->get($titleKey),
            data: [
                'adminEditor' => $this->adminEditorDefinitions->create(
                    role: $role,
                    permissionGroups: $editorData['permissionGroups'],
                    rootProtected: $rootProtected,
                    mode: $mode,
                ),
                'adminEditorContext' => new AdminEditorRenderContext(
                    values: $role,
                    oldInput: $input,
                    errors: $errors,
                    mode: $mode,
                ),
                'locale' => $locale,
            ],
        );
    }
}
