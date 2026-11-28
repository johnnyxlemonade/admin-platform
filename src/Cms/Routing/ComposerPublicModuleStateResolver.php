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

namespace Lemonade\Admin\Cms\Routing;

use Lemonade\Admin\Modules\Catalog\ModuleCatalog;
use Lemonade\Cms\Routing\Module\PublicModuleStateResolverInterface;

/**
 * Odvozuje dostupnost verejne CMS routy z Composer katalogu
 */
final readonly class ComposerPublicModuleStateResolver implements PublicModuleStateResolverInterface
{
    /**
     * Nastavuje canonical Composer katalog modulu
     */
    public function __construct(private ModuleCatalog $modules) {}

    /**
     * Overi, zda je modul soucasti Composer instalace aplikace
     */
    public function isDiscoveredInstalledAndEnabled(string $moduleCode): bool
    {
        return $this->modules->has($moduleCode);
    }
}
