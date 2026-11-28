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
 * Deklaruje auditni prezentaci udalosti vlastnene administracnim modulem
 */
final readonly class AuditEventDefinition
{
    /**
     * Vytvori definici udalosti s lokalizovanym popiskem a volitelnou ikonou
     */
    public function __construct(
        public string $suffix,
        public string $translationKey,
        public AdminIcon|null $icon = null,
    ) {
        if ($this->suffix === '') {
            throw new InvalidArgumentException('Audit event suffix must not be empty.');
        }

        if ($this->translationKey === '') {
            throw new InvalidArgumentException('Audit event translation key must not be empty.');
        }
    }
}
