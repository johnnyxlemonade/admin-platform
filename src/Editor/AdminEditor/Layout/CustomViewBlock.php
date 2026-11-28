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
 * Zpracovava data potrebna pro administracni editor
 */
final readonly class CustomViewBlock implements AdminEditorBlock
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
     * @param array<string, mixed> $context
     */
    public function __construct(private string $view, private array $context = [])
    {
        if (trim($view) === '') {
            throw new InvalidArgumentException('Custom view path must not be empty.');
        }
    }

    /**
     * Zpracovava hodnotu view v konfiguraci editoru
     */
    public function view(): string
    {
        return $this->view;
    }

    /**
     * Zpracovava hodnotu context v konfiguraci editoru
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->context;
    }
}
