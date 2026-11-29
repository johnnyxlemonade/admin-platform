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
 * Declares an audit event presentation owned by the administrative module
 */
final readonly class AuditEventDefinition
{
    /**
     * Creates an event definition with a localized label and an optional icon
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
