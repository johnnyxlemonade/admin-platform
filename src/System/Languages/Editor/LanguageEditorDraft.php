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

namespace Lemonade\Admin\System\Languages\Editor;

/**
 * Provides empty values for the editor, without a default or active state
 */
final readonly class LanguageEditorDraft
{
    /**
     * Composes values compatible with the modal create/edit editor
     *
     * @return array{
     *     id: null,
     *     code: string,
     *     name: string,
     *     enabled: int,
     *     is_default: int,
     *     sort_order: int,
     * }
     */
    public function values(): array
    {
        return [
            'id' => null,
            'code' => '',
            'name' => '',
            'enabled' => 0,
            'is_default' => 0,
            'sort_order' => 0,
        ];
    }
}
