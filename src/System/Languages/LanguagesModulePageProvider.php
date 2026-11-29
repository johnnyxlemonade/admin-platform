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

namespace Lemonade\Admin\System\Languages;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\DataGrid\DataGridPrimaryAction;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorRenderContext;
use Lemonade\Admin\Editor\EditorLoaded;
use Lemonade\Admin\Icon\AdminIcon;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\Contract\ModuleModalEditorPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Languages\DataGrid\LanguagesDataGrid;
use Lemonade\Admin\System\Languages\Editor\LanguageEditorDraft;
use Lemonade\Admin\System\Languages\Editor\LanguagesAdminEditorDefinitionFactory;
use Lemonade\Admin\System\Languages\Models\LanguageRecord;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use LogicException;

/**
 * Generates the index page for the system languages data grid
 */
final readonly class LanguagesModulePageProvider implements ModuleIndexPageProviderInterface, ModuleModalEditorPageProviderInterface
{
    public function __construct(
        private LanguagesDataGrid $grid,
        private TranslatorInterface $translator,
        private AuthorizationService $authorization,
        private UrlGenerator $urls,
        private LanguagesAdminEditorDefinitionFactory $editorDefinitions,
    ) {}

    public function indexPermission(): string
    {
        return 'system.languages.view';
    }

    /**
     * Adds the "create" action only for users with the appropriate permission
     */
    public function index(string $locale): ModulePage
    {
        $action = $this->authorization->hasPermission('system.languages.create')
            ? new DataGridPrimaryAction(
                translationKey: 'languages.actions.create',
                icon: AdminIcon::PlusLg,
                href: '#',
                modalUrl: $this->urls->route(name: 'admin.api.modal.create', params: ['module' => 'languages']),
                modalSize: 'medium',
            )
            : null;
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'languages',
            title: $this->translator->get('languages.list.title'),
            description: $this->translator->get('languages.list.description'),
            endpoint: $this->urls->route(name: 'admin.api.datagrid.index', params: ['module' => 'languages']),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: $action,
            loadingText: $this->translator->get('languages.list.loading'),
            emptyText: $this->translator->get('languages.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage(
            view: 'admin::datagrid.index',
            title: $viewModel->title(),
            data: ['dataGrid' => $viewModel, 'locale' => $locale],
        );
    }

    /**
     * Creates a modal editor from the default language draft
     */
    public function modalCreate(EditorLoaded $editor, string $locale): ModulePage
    {
        $language = $editor->data()['language'] ?? null;
        if (!$language instanceof LanguageEditorDraft) {
            throw new LogicException('Languages create editor did not return a language draft.');
        }

        return $this->modalPage(
            titleKey: 'languages.editor.create_title',
            descriptionKey: 'languages.editor.create_description',
            adminEditor: $this->editorDefinitions->modalCreate(),
            values: $language->values(),
            locale: $locale,
            editing: false,
        );
    }

    /**
     * Assembles the modal editor from the loaded language records
     */
    public function modalEdit(EditorLoaded $editor, string $locale): ModulePage
    {
        $language = $editor->data()['language'] ?? null;
        if (!$language instanceof LanguageRecord) {
            throw new LogicException('Languages edit editor did not return a language record.');
        }

        return $this->modalPage(
            titleKey: 'languages.editor.title',
            descriptionKey: 'languages.editor.description',
            adminEditor: $this->editorDefinitions->modal($language),
            values: $this->values($language),
            locale: $locale,
            editing: true,
        );
    }

    /**
     * Assembles the presentation data for the language editor modal
     *
     * @param array<string, mixed> $values
     */
    private function modalPage(string $titleKey, string $descriptionKey, AdminEditorDefinition $adminEditor, array $values, string $locale, bool $editing): ModulePage
    {
        return new ModulePage(
            view: 'admin::components.admin-editor-modal',
            title: $this->translator->get($titleKey),
            data: [
                'title' => $this->translator->get($titleKey),
                'titleKey' => $titleKey,
                'description' => $this->translator->get($descriptionKey),
                'descriptionKey' => $descriptionKey,
                'modalId' => 'languages-modal-editor',
                'adminEditor' => $adminEditor,
                'adminEditorContext' => new AdminEditorRenderContext(
                    values: $values,
                    oldInput: [],
                    errors: [],
                    mode: $editing ? 'edit' : 'create',
                ),
                'locale' => $locale,
            ],
        );
    }

    /**
     * Converts the read model to the values expected by the modal editor
     *
     * @return array{id:int,code:string,name:string,enabled:int,is_default:int,sort_order:int}
     */
    private function values(LanguageRecord $language): array
    {
        return [
            'id' => $language->id(),
            'code' => $language->code(),
            'name' => $language->name(),
            'enabled' => $language->enabled() ? 1 : 0,
            'is_default' => $language->isDefault() ? 1 : 0,
            'sort_order' => $language->sortOrder(),
        ];
    }
}
