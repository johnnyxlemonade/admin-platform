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

namespace Lemonade\Admin\Editor;

/**
 * Processes the data required for the administrative editor
 */
final readonly class EditorLoaded
{
    /**
     * Sets dependencies and validates input values for the object
     * @param array<string, mixed> $data
     */
    public function __construct(
        private EditorDefinition $definition,
        private array $data,
    ) {}

    /**
     * Processes the definition value in the editor configuration
     */
    public function definition(): EditorDefinition
    {
        return $this->definition;
    }

    /**
     * Processes the data within the editor configuration
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }
}
