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

namespace Lemonade\Admin\Editor\AdminEditor;

use InvalidArgumentException;
use Lemonade\Admin\Action\Presentation\AdminActionFormDefinition;
use Lemonade\Admin\Editor\AdminEditor\Action\AdminEditorSaveBarDefinition;
use Lemonade\Admin\Editor\AdminEditor\Header\AdminEditorHeaderDefinition;
use Lemonade\Admin\Editor\AdminEditor\Layout\AdminEditorSidebarDefinition;
use Lemonade\Admin\Editor\AdminEditor\Layout\AdminEditorTab;
use Lemonade\Admin\Editor\AdminEditor\Layout\AdminEditorTabsBlock;
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;

/**
 * Describes the immutable configuration of the admin editor
 */
final readonly class AdminEditorDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<AdminEditorBlock> $blocks
     * @param list<AdminEditorTab> $tabs
     */
    public function __construct(
        private string $id,
        private AdminActionFormDefinition $form,
        private ?AdminEditorHeaderDefinition $header,
        private array $blocks,
        private array $tabs = [],
        private ?AdminEditorSidebarDefinition $sidebar = null,
        private ?AdminEditorSaveBarDefinition $saveBar = null,
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Admin editor ID must not be empty.');
        }
        foreach ($blocks as $block) {
            if (!$block instanceof AdminEditorBlock) {
                throw new InvalidArgumentException('Editor blocks must implement AdminEditorBlock.');
            }
        }
        if ($tabs !== [] && $blocks !== []) {
            throw new InvalidArgumentException('Editor cannot define root blocks and tabs together.');
        }

        $tabIds = [];
        $defaultTabs = 0;
        foreach ($tabs as $tab) {
            if (!$tab instanceof AdminEditorTab) {
                throw new InvalidArgumentException('Editor tabs must be AdminEditorTab instances.');
            }
            if (isset($tabIds[$tab->id()])) {
                throw new InvalidArgumentException('Editor tab IDs must be unique.');
            }
            $tabIds[$tab->id()] = true;
            $defaultTabs += $tab->default() ? 1 : 0;
        }
        if ($tabs !== [] && $defaultTabs !== 1) {
            throw new InvalidArgumentException('Tabbed editor must define exactly one default tab.');
        }

        $sectionBlocks = $blocks;
        foreach ($tabs as $tab) {
            $sectionBlocks = [...$sectionBlocks, ...$tab->blocks()];
        }
        if ($sidebar !== null) {
            $sectionBlocks = [...$sectionBlocks, ...$sidebar->panels()];
        }
        $this->assertUniqueSectionIds($sectionBlocks);
    }

    /**
     * Processes the value of 'id' in the editor configuration
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Processes the form value in the editor configuration
     */
    public function form(): AdminActionFormDefinition
    {
        return $this->form;
    }

    /**
     * Processes the header value in the editor configuration
     */
    public function header(): ?AdminEditorHeaderDefinition
    {
        return $this->header;
    }

    /**
     * Processes the `blocks` value in the editor configuration
     * @return list<AdminEditorBlock>
     */
    public function blocks(): array
    {
        return $this->blocks;
    }

    /**
     * Processes the tabs configuration for the editor
     * @return list<AdminEditorTab>
     */
    public function tabs(): array
    {
        return $this->tabs;
    }

    /**
     * Handles the value of the sidebar in the editor configuration
     */
    public function sidebar(): ?AdminEditorSidebarDefinition
    {
        return $this->sidebar;
    }

    /**
     * Handles the value of the save bar in the editor configuration
     */
    public function saveBar(): ?AdminEditorSaveBarDefinition
    {
        return $this->saveBar;
    }

    /**
     * Verifies the assertUniqueSectionIds condition and throws an exception if it is violated
     * @param list<AdminEditorBlock> $blocks
     * @param array<string, true> $sectionIds
     * @param array<string, true> $tabBlockIds
     */
    private function assertUniqueSectionIds(
        array $blocks,
        array &$sectionIds = [],
        array &$tabBlockIds = [],
    ): void {
        foreach ($blocks as $block) {
            if ($block instanceof AdminEditorTabsBlock) {
                if (isset($tabBlockIds[$block->id()])) {
                    throw new InvalidArgumentException('Editor nested tab block IDs must be unique.');
                }
                $tabBlockIds[$block->id()] = true;
                foreach ($block->tabs() as $tab) {
                    $this->assertUniqueSectionIds($tab->blocks(), $sectionIds, $tabBlockIds);
                }

                continue;
            }
            if (!$block instanceof SectionBlock) {
                continue;
            }
            if (isset($sectionIds[$block->id()])) {
                throw new InvalidArgumentException('Editor section and panel IDs must be unique.');
            }
            $sectionIds[$block->id()] = true;
            $this->assertUniqueSectionIds($block->blocks(), $sectionIds, $tabBlockIds);
        }
    }
}
