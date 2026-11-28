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
 * Urcuje indexovou stranku poskytovanou admin modulem
 */
interface ModuleIndexPageProviderInterface
{
    /**
     * Vraci opravneni potrebne pro otevreni indexove stranky modulu
     */
    public function indexPermission(): string;

    /**
     * Vytvari indexovou stranku modulu pro zvolene UI locale
     */
    public function index(string $locale): ModulePage;
}
