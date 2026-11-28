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

/**
 * Popisuje nemennou konfiguraci admineditorsidebar
 */
final readonly class AdminEditorSidebarDefinition
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
     * @param list<SectionBlock> $panels
     */
    public function __construct(private array $panels)
    {
        foreach ($panels as $panel) {
            if (!$panel instanceof SectionBlock) {
                throw new \InvalidArgumentException('Sidebar panels must be SectionBlock instances.');
            }
        }
    }

    /**
     * Zpracovava hodnotu panels v konfiguraci editoru
     * @return list<SectionBlock>
     */
    public function panels(): array
    {
        return $this->panels;
    }
}
