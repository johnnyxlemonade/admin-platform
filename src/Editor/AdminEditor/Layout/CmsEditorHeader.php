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

namespace Lemonade\Admin\Editor\AdminEditor\Layout;

use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorActionDefinition;
use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderContextDefinition;
use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderDefinition;

/**
 * Renders the CMS editor header with navigation and an optional language context
 */
final class CmsEditorHeader
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates a header with breadcrumbs, actions, and editor context
     */
    public static function create(string $module, string $indexUrl, ?AdminEditorHeaderContextDefinition $context, ?string $moduleName = null): AdminEditorHeaderDefinition
    {
        $titleKey = $module . '.editor.title';
        $moduleBreadcrumb = $moduleName === null
            ? ['label' => '', 'labelKey' => $module . '.module.name', 'href' => $indexUrl]
            : ['label' => $moduleName, 'href' => $indexUrl];

        return new AdminEditorHeaderDefinition(
            title: '',
            titleKey: $titleKey,
            breadcrumbs: [
                $moduleBreadcrumb,
                ['label' => '', 'labelKey' => $titleKey, 'current' => true],
            ],
            actions: [
                new AdminEditorActionDefinition('', labelKey: 'admin.common.back', href: $indexUrl),
                new AdminEditorActionDefinition('', labelKey: 'admin.common.save', submit: true, primary: true),
            ],
            context: $context,
        );
    }
}
