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

namespace Lemonade\Admin\Modules\Migration;

use Lemonade\Admin\Modules\Manifest\ModuleManifestInterface;
use Lemonade\Framework\Database\Migration\MigrationInterface;

/**
 * Describes module migration
 */
interface ModuleMigrationManifestInterface extends ModuleManifestInterface
{
    /**
     * Returns the module migrations
     *
     * @return list<class-string<MigrationInterface>>
     */
    public function migrations(): array;
}
