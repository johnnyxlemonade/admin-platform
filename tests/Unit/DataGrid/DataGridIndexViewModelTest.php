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

use Lemonade\Admin\Page\ModulePageRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the capability of the isolated page in the root directory
 */
final class DataGridIndexViewModelTest extends TestCase
{
    /**
     * Verifies the independent service ID of all page providers
     */
    public function testPageCapabilitiesAreRegisteredSeparately(): void
    {
        $registry = new ModulePageRegistry();
        $registry->registerIndex('cms.example', 'cms.example.index');
        $registry->registerEditor('cms.example', 'cms.example.editor');
        $registry->registerModalEditor('cms.example', 'cms.example.modal');

        self::assertSame('cms.example.index', $registry->indexProviderServiceId('cms.example'));
        self::assertSame('cms.example.editor', $registry->editorProviderServiceId('cms.example'));
        self::assertSame('cms.example.modal', $registry->modalEditorProviderServiceId('cms.example'));
    }
}
