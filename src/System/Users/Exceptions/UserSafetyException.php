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

namespace Lemonade\Admin\System\Users\Exceptions;

use RuntimeException;

/**
 * Prenasi prekladovy klic Users bezpecnostniho nebo authorization odmitnuti
 */
final class UserSafetyException extends RuntimeException
{
    /**
     * Nastavi prekladovy klic vysvetlujici odmitnutou Users mutaci
     */
    public function __construct(private readonly string $translationKey)
    {
        parent::__construct($translationKey);
    }

    public function translationKey(): string
    {
        return $this->translationKey;
    }
}
