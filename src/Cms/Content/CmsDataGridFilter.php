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

namespace Lemonade\Admin\Cms\Content;

/**
 * Deklaruje vyctovy filtr nad mapovanou domenovou vlastnosti
 */
final readonly class CmsDataGridFilter
{
    /**
     * Nastavuje klic vlastnosti a povolene hodnoty filtru
     *
     * @param list<string> $values
     */
    public function __construct(public string $property, public array $values) {}
}
