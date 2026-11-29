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

namespace Lemonade\Admin\Tests\Unit\Editor;

use Lemonade\Admin\Editor\EditorRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the editor provider catalog is safe to register in the root container
 */
final class EditorRegistryTest extends TestCase
{
    /**
     * Verifies the registration of a service ID without a runtime instance
     */
    public function testItRegistersProviderServiceIdByStableModuleCode(): void
    {
        $registry = new EditorRegistry();
        $registry->register('cms.example', 'cms.example.editor');

        self::assertTrue($registry->has('cms.example'));
        self::assertFalse($registry->has('cms.without-editor'));
        self::assertSame('cms.example.editor', $registry->providerServiceId('cms.example'));
    }
}
