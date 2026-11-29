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

namespace Lemonade\Admin\System\Audit;

use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Audit\DataGrid\AuditDataGrid;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Generates the index page for a read-only audit DataGrid
 */
final readonly class AuditModulePageProvider implements ModuleIndexPageProviderInterface
{
    public function __construct(
        private AuditDataGrid $grid,
        private TranslatorInterface $translator,
        private UrlGenerator $urls,
    ) {}

    public function indexPermission(): string
    {
        return 'system.audit.view';
    }

    /**
     * Constructs a page with a DataGrid and its loading state, localized for the current locale
     */
    public function index(string $locale): ModulePage
    {
        $viewModel = new DataGridIndexViewModel(
            moduleCode: 'audit',
            title: $this->translator->get('audit.list.title'),
            description: $this->translator->get('audit.list.description'),
            endpoint: $this->urls->route(
                name: 'admin.api.datagrid.index',
                params: ['module' => 'audit'],
            ),
            definition: $this->grid->dataGridDefinition(),
            primaryAction: null,
            loadingText: $this->translator->get('audit.list.loading'),
            emptyText: $this->translator->get('audit.list.empty'),
            errorText: $this->translator->get('admin.datagrid.errorDescription'),
        );

        return new ModulePage(
            view: 'admin::datagrid.index',
            title: $viewModel->title(),
            data: ['dataGrid' => $viewModel, 'locale' => $locale],
        );
    }
}
