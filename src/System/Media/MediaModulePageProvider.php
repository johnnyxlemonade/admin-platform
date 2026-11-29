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

namespace Lemonade\Admin\System\Media;

use Lemonade\Admin\DataGrid\DataGridIndexViewModel;
use Lemonade\Admin\Page\Contract\ModuleIndexPageProviderInterface;
use Lemonade\Admin\Page\ModulePage;
use Lemonade\Admin\System\Media\DataGrid\MediaDataGrid;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Generates the index page for the central Media DataGrid
 */
final readonly class MediaModulePageProvider implements ModuleIndexPageProviderInterface
{
    public function __construct(
        private MediaDataGrid $grid,
        private TranslatorInterface $translator,
        private UrlGenerator $urls,
    ) {}

    public function indexPermission(): string
    {
        return 'system.media.view';
    }

    /**
     * Creates both an empty and a populated catalog via a shared DataGrid transport
     */
    public function index(string $locale): ModulePage
    {
        $viewModel = new DataGridIndexViewModel(moduleCode: 'media', title: $this->translator->get('media.list.title'), description: $this->translator->get('media.list.description'), endpoint: $this->urls->route(name: 'admin.api.datagrid.index', params: ['module' => 'media']), definition: $this->grid->dataGridDefinition(), primaryAction: null, loadingText: $this->translator->get('media.list.loading'), emptyText: $this->translator->get('media.list.empty'), errorText: $this->translator->get('admin.datagrid.errorDescription'));

        return new ModulePage(view: 'admin::datagrid.index', title: $viewModel->title(), data: ['dataGrid' => $viewModel, 'locale' => $locale]);
    }
}
