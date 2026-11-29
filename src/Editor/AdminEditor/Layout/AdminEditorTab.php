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
final readonly class AdminEditorTab
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<AdminEditorBlock> $blocks
     */
    public function __construct(
        private string $id,
        private string $label,
        private array $blocks,
        private ?string $labelKey = null,
        private bool $default = false,
        private ?string $badge = null,
    ) {
        if (trim($id) === '' || (trim($label) === '' && ($labelKey === null || trim($labelKey) === ''))) {
            throw new InvalidArgumentException('Tab ID and label must not be empty.');
        }
        foreach ($blocks as $block) {
            if (!$block instanceof AdminEditorBlock) {
                throw new InvalidArgumentException('Tab blocks must implement AdminEditorBlock.');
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
     * Processes the value of the label in the editor configuration
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Handles the value of the labelKey in the editor configuration
     */
    public function labelKey(): ?string
    {
        return $this->labelKey;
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
     * Processes the default value in the editor configuration
     */
    public function default(): bool
    {
        return $this->default;
    }

    /**
     * Processes the badge value in the editor configuration
     */
    public function badge(): ?string
    {
        return $this->badge;
    }
}
