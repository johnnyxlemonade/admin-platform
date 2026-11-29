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

namespace Lemonade\Admin\Page\Contract;

use Lemonade\Admin\Page\ModulePage;

/**
 * Specifies the index page provided by the admin module
 */
interface ModuleIndexPageProviderInterface
{
    /**
     * Returns the permissions required to open the module index page
     */
    public function indexPermission(): string;

    /**
     * Generates the module index page for the specified UI locale
     */
    public function index(string $locale): ModulePage;
}
