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

namespace Lemonade\Admin\DataGrid\Cell;

use InvalidArgumentException;

/**
 * Zobrazuje odkaz v bunce tabulky
 */
final readonly class LinkCell implements DataGridCell
{
    /**
     * Vytvori odkazovou bunku s volitelnym modalem
     */
    public function __construct(
        private string $value,
        private string $url,
        private ?string $modalUrl = null,
        private ?string $modalSize = null,
    ) {
        if ($url === '') {
            throw new InvalidArgumentException('DataGrid link URL must not be empty.');
        }
    }

    /**
     * Vrati text odkazu
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Vrati cilovou adresu odkazu
     */
    public function url(): string
    {
        return $this->url;
    }

    /**
     * Vrati volitelnou adresu modalu
     */
    public function modalUrl(): ?string
    {
        return $this->modalUrl;
    }

    /**
     * Vrati volitelnou velikost modalu
     */
    public function modalSize(): ?string
    {
        return $this->modalSize;
    }
}
