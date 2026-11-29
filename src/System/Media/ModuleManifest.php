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

namespace Lemonade\Admin\System\Media;

use Lemonade\Admin\Modules\Manifest\ModuleManifestDefinition;

/**
 * Declares the System Media module for the discovery catalog
 */
final class ModuleManifest extends ModuleManifestDefinition
{
    public function __construct()
    {
        parent::__construct('system.media', MediaModuleProvider::class, 'media.module.name');
    }
}
