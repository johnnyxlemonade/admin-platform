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

namespace Lemonade\Admin\System\Translations;

use Lemonade\Admin\Modules\Manifest\ModuleManifestDefinition;

/**
 * Declares a system module for translations for module discovery
 */
final class ModuleManifest extends ModuleManifestDefinition
{
    /**
     * Sets the identity and system module translation provider
     */
    public function __construct()
    {
        parent::__construct('system.translations', TranslationsModuleProvider::class, 'translations.module.name');
    }
}
