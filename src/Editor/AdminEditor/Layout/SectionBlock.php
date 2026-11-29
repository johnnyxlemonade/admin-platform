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

use InvalidArgumentException;
use Lemonade\Admin\Editor\AdminEditor\AdminEditorBlock;

/**
 * Processes the data required for the administrative editor
 */
final readonly class SectionBlock implements AdminEditorBlock
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<AdminEditorBlock> $blocks
     */
    public function __construct(
        private string $id,
        private array $blocks,
        private ?string $title = null,
        private ?string $titleKey = null,
        private ?string $description = null,
        private ?string $descriptionKey = null,
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Section ID must not be empty.');
        }
        foreach ($blocks as $block) {
            if (!$block instanceof AdminEditorBlock) {
                throw new InvalidArgumentException('Section blocks must implement AdminEditorBlock.');
            }
        }
    }

    /**
     * Processes the value of 'id' in the editor configuration
     */
    public function id(): string
    {
        return $this->id;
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
     * Processes the value of the title in the editor configuration
     */
    public function title(): ?string
    {
        return $this->title;
    }

    /**
     * Handles the value of the titleKey in the editor configuration
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }

    /**
     * Processes the value of the description in the editor configuration
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Handles the descriptionKey value in the editor configuration
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }
}
