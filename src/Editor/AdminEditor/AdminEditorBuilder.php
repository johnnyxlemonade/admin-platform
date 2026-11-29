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
use Lemonade\Admin\Editor\AdminEditor\Layout\SectionBlock;

/**
 * Constructs the definition of the administrative editor step by step
 */
final class AdminEditorBuilder
{
    private ?AdminActionFormDefinition $form = null;
    private ?AdminEditorHeaderDefinition $header = null;
    /** @var list<AdminEditorBlock> */ private array $blocks = [];
    /** @var list<AdminEditorTab> */ private array $tabs = [];
    private ?AdminEditorSidebarDefinition $sidebar = null;
    private ?AdminEditorSaveBarDefinition $saveBar = null;

    /**
     * Sets dependencies and validates input values for the object
     */
    private function __construct(private readonly string $id)
    {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Admin editor ID must not be empty.');
        }
    }

    /**
     * Creates a new instance with the provided configuration
     */
    public static function create(string $id): self
    {
        return new self($id);
    }

    /**
     * Processes the form value in the editor configuration
     */
    public function form(AdminActionFormDefinition $form): self
    {
        $this->form = $form;
        return $this;
    }

    /**
     * Processes the header value in the editor configuration
     */
    public function header(AdminEditorHeaderDefinition $header): self
    {
        $this->header = $header;
        return $this;
    }

    /**
     * Processes the value of the block in the editor configuration
     */
    public function block(AdminEditorBlock $block): self
    {
        $this->blocks[] = $block;
        return $this;
    }

    /**
     * Processes the section value in the editor configuration
     */
    public function section(SectionBlock $section): self
    {
        return $this->block($section);
    }

    /**
     * Processes the value of the "tab" configuration setting for the editor
     */
    public function tab(AdminEditorTab $tab): self
    {
        $this->tabs[] = $tab;
        return $this;
    }

    /**
     * Handles the value of the sidebar in the editor configuration
     */
    public function sidebar(AdminEditorSidebarDefinition $sidebar): self
    {
        $this->sidebar = $sidebar;
        return $this;
    }

    /**
     * Handles the value of the save bar in the editor configuration
     */
    public function saveBar(AdminEditorSaveBarDefinition $saveBar): self
    {
        $this->saveBar = $saveBar;
        return $this;
    }

    /**
     * Assembles the final editor definition from the collected parts
     */
    public function build(): AdminEditorDefinition
    {
        if ($this->form === null) {
            throw new InvalidArgumentException('Admin editor requires a form definition.');
        }

        return new AdminEditorDefinition($this->id, $this->form, $this->header, $this->blocks, $this->tabs, $this->sidebar, $this->saveBar);
    }
}
