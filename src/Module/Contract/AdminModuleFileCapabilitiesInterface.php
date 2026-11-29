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

namespace Lemonade\Admin\Module\Contract;

use Lemonade\Admin\Presentation\AdminFileCapabilities;

/**
 * Declares the standard file capability owned by the administrative module
 */
interface AdminModuleFileCapabilitiesInterface
{
    /**
     * Returns the declared file capabilities for the module
     */
    public function fileCapabilities(): AdminFileCapabilities;
}
