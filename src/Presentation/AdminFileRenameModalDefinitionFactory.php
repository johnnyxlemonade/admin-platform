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

namespace Lemonade\Admin\Presentation;

use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorBuilder;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorDefinition;
use Lemonade\Admin\Editor\AdminEditor\Field\Field;
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;
use Lemonade\Framework\Routing\UrlGenerator;

/**
 * Creates a shared modal for editing presentation metadata for a single file identity
 */
final readonly class AdminFileRenameModalDefinitionFactory
{
    /**
     * Sets the canonical Admin route generator
     */
    public function __construct(private readonly UrlGenerator $urls) {}

    /**
     * Creates a presentation metadata editor with a specified file target
     */
    public function modal(string $module, string $usage, int $entityId, int $fileId): AdminEditorDefinition
    {
        return $this->definition(
            route: 'admin.file.collection.rename',
            parameters: [
                'module' => $module,
                'usage' => $usage,
                'entity' => $entityId,
                'file' => $fileId,
            ],
        );
    }

    /**
     * Creates the same definition for the Media Catalog, which authorizes only file identities
     */
    public function mediaModal(int $fileId): AdminEditorDefinition
    {
        return $this->definition(
            route: 'admin.media.presentation.save',
            parameters: ['file' => $fileId],
        );
    }

    /**
     * Creates a form contract based on the selected authenticated presentation endpoint
     *
     * @param array<string,int|string> $parameters
     */
    private function definition(string $route, array $parameters): AdminEditorDefinition
    {
        return AdminEditorBuilder::create('admin.file.presentation')
            ->form(new AdminActionFormDefinition(
                id: 'admin-file-presentation-form',
                action: $this->urls->route($route, $parameters),
                actionUrl: $this->urls->route($route, $parameters),
                actionKey: 'edit',
                novalidate: true,
            ))
            ->block(new SectionBlock(
                id: 'presentation',
                blocks: [
                    Field::text('display_name', labelKey: 'admin.file_upload.display_name')
                        ->required()
                        ->attributes(['maxlength' => '255']),
                    Field::textarea('caption', labelKey: 'admin.file_upload.caption')
                        ->help('', 'admin.file_upload.caption_optional')
                        ->attributes(['maxlength' => '500', 'rows' => '3']),
                ],
            ))
            ->build();
    }
}
