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

use Lemonade\Admin\Editor\EditorLoaded;
use Lemonade\Admin\Page\ModulePage;

/**
 * Creates a modal presentation for creating and editing presentations, provided by the admin module
 */
interface ModuleModalEditorPageProviderInterface
{
    /**
     * Creates a modal presentation from the prepared editor data
     */
    public function modalCreate(EditorLoaded $editor, string $locale): ModulePage;

    /**
     * Creates a modal edit presentation from the loaded editor data
     */
    public function modalEdit(EditorLoaded $editor, string $locale): ModulePage;
}
