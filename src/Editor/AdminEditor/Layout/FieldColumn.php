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
use Lemonade\Admin\Editor\AdminEditor\Field\AdminEditorFieldDefinition;
use Lemonade\Admin\Icon\AdminIcon;

/**
 * Processes the data required for the administrative editor
 */
final readonly class FieldColumn
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private AdminEditorFieldDefinition|CustomViewBlock $field,
        private ?int $sm = null,
        private ?int $md = null,
        private ?int $lg = null,
        private ?int $xl = null,
        private ?int $xxl = null,
        private ?AdminIcon $cardIcon = null,
    ) {
        foreach ([
            'sm' => $sm,
            'md' => $md,
            'lg' => $lg,
            'xl' => $xl,
            'xxl' => $xxl,
        ] as $breakpoint => $span) {
            if ($span !== null && ($span < 1 || $span > 12)) {
                throw new InvalidArgumentException(sprintf('Field column %s span must be between 1 and 12.', $breakpoint));
            }
        }
    }

    /**
     * Processes the value of the field in the editor configuration
     */
    public function field(): AdminEditorFieldDefinition|CustomViewBlock
    {
        return $this->field;
    }

    /**
     * Returns an icon for the optional card surrounding the field
     */
    public function cardIcon(): ?AdminIcon
    {
        return $this->cardIcon;
    }

    /**
     * Processes the value of `md` in the editor configuration
     */
    public function md(): ?int
    {
        return $this->md;
    }

    /**
     * Handles the value of breakpoints in the editor configuration
     * @return array<string, int>
     */
    public function breakpoints(): array
    {
        return array_filter([
            'sm' => $this->sm,
            'md' => $this->md,
            'lg' => $this->lg,
            'xl' => $this->xl,
            'xxl' => $this->xxl,
        ], static fn(?int $span): bool => $span !== null);
    }
}
