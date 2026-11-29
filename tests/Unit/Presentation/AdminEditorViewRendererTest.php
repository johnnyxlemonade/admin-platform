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

namespace Lemonade\Admin\Tests\Unit\Presentation;

use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorFieldRenderer;
use Lemonade\Admin\Editor\AdminEditorViewRenderer;
use Lemonade\Framework\View\ViewRendererInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use ReflectionClass;

/**
 * Verifies that the editor renderer receives all the necessary data from the request
 */
final class AdminEditorViewRendererTest extends TestCase
{
    /**
     * Verifies the default rendering and content addition
     */
    public function testItAddsScopedFieldRendererToBothRenderingPaths(): void
    {
        $fields = (new ReflectionClass(AdminEditorFieldRenderer::class))->newInstanceWithoutConstructor();
        $response = self::createStub(ResponseInterface::class);
        $inner = $this->createMock(ViewRendererInterface::class);
        $inner->expects(self::once())->method('render')->with('admin::page', ['value' => 1, 'adminEditorFields' => $fields], 201)->willReturn($response);
        $inner->expects(self::once())->method('content')->with('admin::partial', ['adminEditorFields' => $fields])->willReturn('content');
        $renderer = new AdminEditorViewRenderer($inner, $fields);

        self::assertSame($response, $renderer->render('admin::page', ['value' => 1], 201));
        self::assertSame('content', $renderer->content('admin::partial'));
    }

    /**
     * Verifies the authority of explicitly passed view data
     */
    public function testExplicitFieldRendererIsNotOverwritten(): void
    {
        $default = (new ReflectionClass(AdminEditorFieldRenderer::class))->newInstanceWithoutConstructor();
        $explicit = (new ReflectionClass(AdminEditorFieldRenderer::class))->newInstanceWithoutConstructor();
        $inner = $this->createMock(ViewRendererInterface::class);
        $inner->expects(self::once())->method('content')->with('admin::partial', ['adminEditorFields' => $explicit])->willReturn('content');

        self::assertSame(
            'content',
            (new AdminEditorViewRenderer($inner, $default))->content('admin::partial', ['adminEditorFields' => $explicit]),
        );
    }
}
