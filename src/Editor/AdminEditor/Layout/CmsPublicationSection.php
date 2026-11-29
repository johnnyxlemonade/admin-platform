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
use Lemonade\Cms\CmsPublicationState;

/**
 * Generates the publication panel based on the editor's permissions
 */
final class CmsPublicationSection
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Describes a conditional requirement, including protection of a shared value
     *
     * @return array<string,string>
     */
    public static function requiredAttributes(
        int $state,
        bool $canPublish,
        bool $globallyRequired = false,
        string $messageKey = 'admin.cms_validation.required',
    ): array {
        $attributes = [
            'data-lemonade-required-message' => $messageKey,
            'data-lemonade-required-active' => $globallyRequired || $state === CmsPublicationState::Published->value ? '1' : '0',
        ];
        if ($canPublish && !$globallyRequired) {
            $attributes['data-lemonade-required-when'] = 'publication_state';
            $attributes['data-lemonade-required-value'] = (string) CmsPublicationState::Published->value;
        }

        return $attributes;
    }

    /**
     * Creates the publication section only if the user has the necessary publishing permissions
     */
    public static function create(string $module, bool $canPublish): ?SectionBlock
    {
        if (!$canPublish) {
            return null;
        }

        return new SectionBlock(
            id: 'publication',
            blocks: [new FieldGroupBlock([
                new FieldColumn(
                    Field::select('publication_state', labelKey: $module . '.fields.publication_state')
                        ->options(array_fill_keys(array_keys(CmsPublicationState::editorOptionLabelKeys()), ''))
                        ->optionLabelKeys(CmsPublicationState::editorOptionLabelKeys())
                        ->help('', 'admin.editor.publication_state_help'),
                    md: 12,
                ),
                new FieldColumn(
                    Field::datetimeLocal('published_at', labelKey: $module . '.fields.published_at')
                        ->help('', 'admin.editor.published_at_help'),
                    md: 12,
                ),
            ])],
            title: '',
            titleKey: $module . '.editor.publication',
            descriptionKey: $module . '.editor.sections.publication_help',
        );
    }
}
