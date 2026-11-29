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
 * Configures the localized display of the audit module
 */
final readonly class AuditModulePresentation
{
    /**
     * Creates a module view with a localized name and an optional icon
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
     * Returns the module code
     */
    public function moduleCode(): string
    {
        return $this->moduleCode;
    }

    /**
     * Returns the translation key for the module name
     */
    public function nameKey(): string
    {
        return $this->nameKey;
    }

    /**
     * Returns an optional icon for the module
     */
    public function icon(): AdminIcon|null
    {
        return $this->icon;
    }

    /**
     * Returns the module's own name without translation
     */
    public function name(): ?string
    {
        return $this->name;
    }
}
