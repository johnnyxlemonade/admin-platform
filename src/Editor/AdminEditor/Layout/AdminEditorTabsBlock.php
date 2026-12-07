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
 * Groups existing AdminEditor tabs inside another editor block
 */
final readonly class AdminEditorTabsBlock implements AdminEditorBlock
{
    /**
     * @param list<AdminEditorTab> $tabs
     */
    public function __construct(private string $id, private array $tabs)
    {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Admin editor tab block ID must not be empty.');
        }

        $tabIds = [];
        $defaultTabs = 0;
        foreach ($tabs as $tab) {
            if (!$tab instanceof AdminEditorTab) {
                throw new InvalidArgumentException('Admin editor tab blocks must contain AdminEditorTab instances.');
            }
            if (isset($tabIds[$tab->id()])) {
                throw new InvalidArgumentException('Admin editor tab block IDs must be unique.');
            }
            $tabIds[$tab->id()] = true;
            $defaultTabs += $tab->default() ? 1 : 0;
        }
        if ($tabs === [] || $defaultTabs !== 1) {
            throw new InvalidArgumentException('Admin editor tab block must define tabs and exactly one default tab.');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    /**
     * @return list<AdminEditorTab>
     */
    public function tabs(): array
    {
        return $this->tabs;
    }
}
