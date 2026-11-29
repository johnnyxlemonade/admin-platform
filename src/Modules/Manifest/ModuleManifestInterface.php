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

namespace Lemonade\Admin\Modules\Manifest;

use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Describes the module manifest
 */
interface ModuleManifestInterface
{
    /**
     * Returns the module code
     */
    public function code(): string;

    /**
     * Returns the translation key for the module name
     */
    public function labelKey(): string;

    /**
     * Returns the module service provider
     *
     * @return class-string<ServiceProviderInterface>
     */
    public function runtimeProvider(): string;
}
