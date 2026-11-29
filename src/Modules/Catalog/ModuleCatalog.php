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

namespace Lemonade\Admin\Modules\Catalog;

use Lemonade\Framework\Core\Context\ApplicationContext;

/**
 * Lists the available modules within the application
 */
final class ModuleCatalog
{
    private readonly ModuleManifestDiscovery $discovery;

    /** @var list<AvailableModule>|null */
    private ?array $modules = null;

    /**
     * Configures Composer discovery for a single application bootstrap
     */
    public function __construct(ApplicationContext $context)
    {
        $this->discovery = new ModuleManifestDiscovery($context);
    }

    /**
     * Returns the modules declared by Composer for a single application bootstrap
     *
     * @return list<AvailableModule>
     */
    public function all(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        return $this->modules = $this->discovery->discover();
    }

    /**
     * Verifies the availability of the module based on its stable code
     */
    public function has(string $code): bool
    {
        foreach ($this->all() as $module) {
            if ($module->code() === $code) {
                return true;
            }
        }

        return false;
    }
}
