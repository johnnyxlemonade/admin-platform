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

use Lemonade\Admin\Modules\Manifest\ModuleManifestInterface;

/**
 * Describes the Composer package and the module manifest for an available application module
 */
final readonly class AvailableModule
{
    /**
     * Sets the manifest and Composer metadata for the module
     */
    public function __construct(
        private ModuleManifestInterface $manifest,
        private string $packageName,
        private string $version,
        private string $description,
    ) {}

    /**
     * Returns the module's manifest at runtime
     */
    public function manifest(): ModuleManifestInterface
    {
        return $this->manifest;
    }

    /**
     * Returns a stable module code
     */
    public function code(): string
    {
        return $this->manifest->code();
    }

    /**
     * Returns the Composer name of the owning package
     */
    public function packageName(): string
    {
        return $this->packageName;
    }

    /**
     * Returns the version of the Composer package owned by the current user
     */
    public function version(): string
    {
        return $this->version;
    }

    /**
     * Returns the description of the owning Composer package
     */
    public function description(): string
    {
        return $this->description;
    }
}
