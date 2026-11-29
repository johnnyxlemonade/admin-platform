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
 * Holds the basic module manifest data
 */
class ModuleManifestDefinition implements ModuleManifestInterface
{
    /** @param class-string<ServiceProviderInterface> $runtimeProvider */
    public function __construct(
        private readonly string $code,
        private readonly string $runtimeProvider,
        private readonly string $labelKey = '',
    ) {}

    /**
     * Returns a stable module code
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the translation key for the module name
     */
    public function labelKey(): string
    {
        return $this->labelKey !== '' ? $this->labelKey : $this->code;
    }

    /**
     * Returns a provider that registers the runtime capabilities of the module
     */
    public function runtimeProvider(): string
    {
        return $this->runtimeProvider;
    }
}
