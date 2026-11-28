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

namespace Lemonade\Admin\Tests\Unit\DataGrid;

use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\DataGrid\DataGridPrimaryAction;
use Lemonade\Admin\Icon\AdminIcon;
use PHPUnit\Framework\TestCase;

/**
 * Overuje primary akci nad existujicim editor action formularem
 */
final class DataGridPrimaryActionTest extends TestCase
{
    /**
     * Primary action drzi jeden canonical formular bez duplikace transportnich hodnot
     */
    public function testActionUsesExistingEditorFormDefinition(): void
    {
        $form = new AdminActionFormDefinition(
            id: 'news-create-draft-form',
            action: '/admin/cms/news/create',
            actionUrl: '/admin/cms/news/ajax',
            actionKey: 'create',
            navigateToEditAfterCreate: true,
        );

        $action = DataGridPrimaryAction::action('news.actions.create', AdminIcon::PlusLg, $form);

        self::assertSame($form, $action->actionForm());
        self::assertNull($action->href());
        self::assertNull($action->modalUrl());
    }
}
