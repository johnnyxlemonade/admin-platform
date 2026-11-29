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

namespace Lemonade\Admin\Tests\Unit\Editor\AdminEditor;

use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderContextDefinition;
use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderContextItem;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the metadata of language variations in the shared editor context
 */
final class AdminEditorHeaderContextDefinitionTest extends TestCase
{
    /**
     * Derives the summary solely from the reliably known existence of mutations
     */
    public function testItCountsExistingTranslations(): void
    {
        $context = new AdminEditorHeaderContextDefinition('Language versions', [
            new AdminEditorHeaderContextItem('Czech', '/cs', code: 'cs', translationExists: true),
            new AdminEditorHeaderContextItem('English', '/en', code: 'en', translationExists: false),
            new AdminEditorHeaderContextItem('German', '/de', code: 'de', translationExists: true),
        ]);

        self::assertSame(['existing' => 2, 'total' => 3], $context->translationCounts());
    }

    /**
     * Does not display misleading summary when translation metadata is incomplete
     */
    public function testItOmitsCountsWithoutCompleteTranslationMetadata(): void
    {
        $context = new AdminEditorHeaderContextDefinition('Other context', [
            new AdminEditorHeaderContextItem('First', '/first'),
            new AdminEditorHeaderContextItem('Second', '/second', translationExists: true),
        ]);

        self::assertNull($context->translationCounts());
    }
}
