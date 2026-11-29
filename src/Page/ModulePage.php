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

namespace Lemonade\Admin\Page;

/**
 * Describes the data for the administrative module page
 */
final readonly class ModulePage
{
    /**
     * Sets the values for the administration page
     * @param array<string, mixed> $data
     */
    public function __construct(
        private string $view,
        private string $title,
        private array $data,
    ) {}

    /**
     * Returns the administrative page template
     */
    public function view(): string
    {
        return $this->view;
    }

    /**
     * Returns the title of the administrative page
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns the data passed to the page template
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }
}
