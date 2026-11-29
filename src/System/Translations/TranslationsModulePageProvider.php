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

namespace Lemonade\Admin\System\Translations;

use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorRenderContext;
use Lemonade\Admin\Editor\EditorLoaded;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\Contract\ModuleModalEditorPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Translations\DataGrid\TranslationsDataGrid;
use Lemonade\Admin\System\Translations\Editor\TranslationsAdminEditorDefinitionFactory;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;
use LogicException;

/**
 * Creates the index and editor page for runtime translation management
 */
final readonly class TranslationsModulePageProvider implements ModuleIndexPageProviderInterface, ModuleModalEditorPageProviderInterface
{
    /**
     * Sets the grid and the localized presentation index
     */
    public function __construct(
        private TranslationsDataGrid $grid,
        private TranslatorInterface $translator,
        private UrlGenerator $urls,
        private TranslationsAdminEditorDefinitionFactory $editorDefinitions,
    ) {}

    /**
     * Returns the permission required for the index projection
     */
    public function indexPermission(): string
    {
        return 'system.translations.view';
    }

    /**
     * Creates a DataGrid without a create action, as the source catalog is read-only
     */
    public function index(string $locale): ModulePage
    {
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'translations',
            title: $this->translator->get('translations.list.title'),
            description: $this->translator->get('translations.list.description'),
            endpoint: $this->urls->route('admin.api.datagrid.index', ['module' => 'translations']),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: null,
            loadingText: $this->translator->get('translations.list.loading'),
            emptyText: $this->translator->get('translations.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage('admin::datagrid.index', $viewModel->title(), ['dataGrid' => $viewModel, 'locale' => $locale]);
    }

    /**
     * Rejects modal creation because the translation source directory is read-only
     */
    public function modalCreate(EditorLoaded $editor, string $locale): ModulePage
    {
        throw new LogicException('Translations does not support modal creation.');
    }

    /**
     * Assembles the modal edit presentation identity for the translation
     */
    public function modalEdit(EditorLoaded $editor, string $locale): ModulePage
    {
        $translation = $editor->data()['translation'] ?? null;
        if (!is_array($translation)) {
            throw new LogicException('Translations editor did not return a translation projection.');
        }

        /** @var array{id:int,locale:string,owner:string,group:string,key:string,source:string,effective:string,overrideValue:string|null,overridden:bool,missingSource:bool} $translation */
        return new ModulePage(
            view: 'admin::components.admin-editor-modal',
            title: $this->translator->get('translations.editor.title'),
            data: [
                'title' => $this->translator->get('translations.editor.title'),
                'titleKey' => 'translations.editor.title',
                'description' => $this->translator->get('translations.editor.description'),
                'descriptionKey' => 'translations.editor.description',
                'modalId' => 'translations-modal-editor',
                'adminEditor' => $this->editorDefinitions->modal($translation),
                'adminEditorContext' => new AdminEditorRenderContext(
                    values: $translation + ['value' => $translation['overrideValue'] ?? ''],
                    oldInput: [],
                    errors: [],
                    mode: 'edit',
                ),
                'locale' => $locale,
            ],
        );
    }
}
