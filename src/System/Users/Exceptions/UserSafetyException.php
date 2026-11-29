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
 * Carries the translation key for a Users security or authorization rejection
 */
final class UserSafetyException extends RuntimeException
{
    /**
     * Sets the translation key explaining the rejected user mutation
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
