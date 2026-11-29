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
 * Determines the availability of the public CMS route based on the Composer catalog
 */
final readonly class ComposerPublicModuleStateResolver implements PublicModuleStateResolverInterface
{
    /**
     * Sets the canonical Composer module directory
     */
    public function __construct(private ModuleCatalog $modules) {}

    /**
     * Verifies whether the module is part of the application's Composer installation
     */
    public function isDiscoveredInstalledAndEnabled(string $moduleCode): bool
    {
        return $this->modules->has($moduleCode);
    }
}
