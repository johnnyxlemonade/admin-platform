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
 * Popisuje manifest modulu
 */
interface ModuleManifestInterface
{
    /**
     * Vrati kod modulu
     */
    public function code(): string;

    /**
     * Vrati prekladovy klic nazvu modulu
     */
    public function labelKey(): string;

    /**
     * Vrati poskytovatele sluzeb modulu
     *
     * @return class-string<ServiceProviderInterface>
     */
    public function runtimeProvider(): string;
}
