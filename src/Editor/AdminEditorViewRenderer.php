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

namespace Lemonade\Admin\Editor;

use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorFieldRenderer;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Adds a scoped renderer for editor fields to the request renderer
 */
final readonly class AdminEditorViewRenderer implements ViewRendererInterface
{
    /**
     * Sets the internal renderer and scoped editor renderer
     */
    public function __construct(
        private ViewRendererInterface $inner,
        private AdminEditorFieldRenderer $fields,
    ) {}

    public function render(string $template, array $data = [], int $status = 200): ResponseInterface
    {
        return $this->inner->render($template, $this->data($data), $status);
    }

    public function content(string $template, array $data = []): string
    {
        return $this->inner->content($template, $this->data($data));
    }

    /**
     * Populates default data without overwriting explicit values
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function data(array $data): array
    {
        return $data + ['adminEditorFields' => $this->fields];
    }
}
