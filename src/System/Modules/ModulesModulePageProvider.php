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

namespace Lemonade\Admin\System\Modules;

use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Modules\DataGrid\ModulesDataGrid;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Creates a read-only index page for the Composer module
 */
final readonly class ModulesModulePageProvider implements ModuleIndexPageProviderInterface
{
    /**
     * Configures the DataGrid and the indexed presentation's localized texts
     */
    public function __construct(
        private ModulesDataGrid $grid,
        private TranslatorInterface $translator,
        private UrlGenerator $urls,
    ) {}

    public function indexPermission(): string
    {
        return 'system.modules.view';
    }

    /**
     * Generates the DataGrid page for the active administration language
     */
    public function index(string $locale): ModulePage
    {
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'modules',
            title: $this->translator->get('modules.list.title'),
            description: $this->translator->get('modules.list.description'),
            endpoint: $this->urls->route(
                name: 'admin.api.datagrid.index',
                params: ['module' => 'modules'],
            ),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: null,
            loadingText: $this->translator->get('modules.list.loading'),
            emptyText: $this->translator->get('modules.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage(
            view: 'admin::datagrid.index',
            title: $viewModel->title(),
            data: ['dataGrid' => $viewModel, 'locale' => $locale],
        );
    }
}
