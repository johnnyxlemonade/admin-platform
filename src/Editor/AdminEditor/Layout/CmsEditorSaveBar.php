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
use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorSaveBarDefinition;

/**
 * Creates a common save bar for unsaved changes in the CMS editor
 */
final class CmsEditorSaveBar
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates save and discard actions with confirmation
     */
    public static function create(): AdminEditorSaveBarDefinition
    {
        return new AdminEditorSaveBarDefinition(
            primaryAction: new AdminEditorActionDefinition(label: '', labelKey: 'admin.common.save_changes', submit: true, primary: true),
            secondaryAction: new AdminEditorActionDefinition(label: '', labelKey: 'admin.common.discard'),
            titleKey: 'admin.editor.unsaved_changes',
            descriptionKey: 'admin.editor.unsaved_changes_help',
        );
    }
}
