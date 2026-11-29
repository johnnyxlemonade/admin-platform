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

namespace Lemonade\Admin\Module;

use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Finds the administrative module based on the URL segment
 */
final readonly class AdminModuleRouteResolver
{
    /**
     * Configures the dependencies required for working with administrative modules
     */
    public function __construct(private AdminModuleRegistry $adminModules) {}

    /**
     * Returns the module available for the requested URL segment
     */
    public function resolve(string $segment): AdminModuleDefinitionInterface
    {
        return $this->adminModules->definition(
            $this->adminModules->moduleCodeByRouteSegment($segment),
        );
    }

    /**
     * Returns the module metadata for the specified URL segment
     */
    public function metadata(string $segment): AdminModuleMetadata
    {
        $moduleCode = $this->adminModules->moduleCodeByRouteSegment($segment);

        return $this->adminModules->definition($moduleCode)->adminMetadata();
    }

    /**
     * Returns the canonical management route name based on the navigation group of the module
     */
    public function managementRouteName(string $segment, string $action): string
    {
        return $this->managementRouteNameForMetadata($this->metadata($segment), $action);
    }

    /**
     * Returns the canonical management route based on the module's stable code
     */
    public function managementRouteNameForModuleCode(string $moduleCode, string $action): string
    {
        return $this->managementRouteNameForMetadata($this->adminModules->definition($moduleCode)->adminMetadata(), $action);
    }

    /**
     * Returns the canonical management route name based on module metadata
     */
    public function managementRouteNameForMetadata(AdminModuleMetadata $metadata, string $action): string
    {
        return 'admin.' . $metadata->navigationGroup()->value . '.module.' . $action;
    }

    /**
     * Returns a globally unique Admin URL segment for the module based on its stable code
     */
    public function segmentForModuleCode(string $moduleCode): string
    {
        return $this->adminModules->definition($moduleCode)->adminMetadata()->routeSegment();
    }
}
