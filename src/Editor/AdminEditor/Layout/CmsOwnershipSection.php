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
 * Collects audit metadata and authorized ownership management
 */
final class CmsOwnershipSection
{
    /**
     * Prevents the creation of a stateless presentation helper instance
     */
    private function __construct() {}

    /**
     * Creates an ownership panel with an optional action to change the owner
     *
     * @param array<string,mixed> $content
     * @param array<int,string> $ownerOptions
     */
    public static function create(string $module, array $content, bool $canAssignOwner, array $ownerOptions): SectionBlock
    {
        $metadata = [
            [
                'labelKey' => $module . '.fields.created_by',
                'value' => trim((string) ($content['created_by_name'] ?? '')),
                'detail' => trim((string) ($content['created_at'] ?? '')),
            ],
            [
                'labelKey' => $module . '.fields.updated_by',
                'value' => trim((string) ($content['updated_by_name'] ?? '')),
                'detail' => trim((string) ($content['updated_at'] ?? '')),
            ],
            [
                'labelKey' => $module . '.fields.owner',
                'value' => trim((string) ($content['owner_name'] ?? '')),
                'detail' => null,
                'wide' => true,
                'current' => true,
            ],
        ];
        if (($content['deleted_at'] ?? null) !== null) {
            $metadata[] = [
                'labelKey' => $module . '.fields.deleted_by',
                'value' => trim((string) ($content['deleted_by_name'] ?? '')),
                'detail' => trim((string) ($content['deleted_at'] ?? '')),
                'wide' => true,
            ];
        }

        $blocks = [new CustomViewBlock('admin::components.editor-audit-metadata', ['metadata' => $metadata])];
        if ($canAssignOwner) {
            $blocks[] = new FieldGroupBlock([new FieldColumn(
                Field::actionSelect('owner_id', 'assign-owner', labelKey: $module . '.actions.assign_owner', actionLabelKey: $module . '.actions.assign_owner_submit')
                    ->options($ownerOptions)
                    ->attributes(['data-lemonade-searchable' => true]),
                md: 12,
            )]);
        }

        return new SectionBlock(
            id: 'ownership',
            blocks: $blocks,
            title: '',
            titleKey: $module . '.editor.ownership',
            descriptionKey: $module . '.editor.sections.ownership_help',
        );
    }
}
