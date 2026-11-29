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

use Lemonade\Admin\Editor\AdminEditor\Field\Field;

/**
 * Creates a CMS tag field, preserving selected values in the options list
 */
final class CmsTagsField
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates a column for selecting and creating a tag
     *
     * @param list<string> $availableTags
     */
    public static function column(string $module, array $availableTags, mixed $selectedTags): FieldColumn
    {
        $options = [];
        if (is_array($selectedTags)) {
            foreach ($selectedTags as $tagName) {
                if (is_string($tagName)) {
                    $options[$tagName] = $tagName;
                }
            }
        }
        foreach ($availableTags as $tagName) {
            $options[$tagName] = $tagName;
        }

        return new FieldColumn(
            Field::select('tags', labelKey: $module . '.fields.tags')
                ->help('', $module . '.fields.tags_help')
                ->multiple()
                ->options($options)
                ->attributes(['data-lemonade-searchable' => true, 'data-lemonade-allow-create' => true]),
            md: 12,
        );
    }
}
