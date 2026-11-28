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
final readonly class SectionBlock implements AdminEditorBlock
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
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
     * Zpracovava hodnotu id v konfiguraci editoru
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Zpracovava hodnotu blocks v konfiguraci editoru
     * @return list<AdminEditorBlock>
     */
    public function blocks(): array
    {
        return $this->blocks;
    }

    /**
     * Zpracovava hodnotu title v konfiguraci editoru
     */
    public function title(): ?string
    {
        return $this->title;
    }

    /**
     * Zpracovava hodnotu titlekey v konfiguraci editoru
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }

    /**
     * Zpracovava hodnotu description v konfiguraci editoru
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Zpracovava hodnotu descriptionkey v konfiguraci editoru
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }
}
