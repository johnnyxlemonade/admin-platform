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

namespace Lemonade\Admin\Audit;

use InvalidArgumentException;

use Lemonade\Admin\Icon\AdminIcon;

/**
 * Nastavuje lokalizovane zobrazeni modulu v auditu
 */
final readonly class AuditModulePresentation
{
    /**
     * Vytvori zobrazeni modulu s lokalizovanym nazvem a volitelnou ikonou
     */
    public function __construct(
        private string $moduleCode,
        private string $nameKey,
        private AdminIcon|null $icon = null,
        private ?string $name = null,
    ) {
        if ($this->moduleCode === '' || $this->nameKey === '') {
            throw new InvalidArgumentException('Audit module presentation identity and localization fields must not be empty.');
        }
    }

    /**
     * Vrati kod modulu
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Vrati prekladovy klic nazvu modulu
     */
    public function nameKey(): string
    {
        return $this->nameKey;
    }

    /**
     * Vrati volitelnou ikonu modulu
     */
    public function icon(): AdminIcon|null
    {
        return $this->icon;
    }

    /**
     * Vraci vlastni nazev modulu bez prekladu
     */
    public function name(): ?string
    {
        return $this->name;
    }
}
