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

namespace Lemonade\Admin\Editor\Exception;

use RuntimeException;
use Throwable;

/**
 * Returns a generic error or localized errors for specific editor fields
 */
final class EditorValidationException extends RuntimeException
{
    /**
     * Sets the general translation key and optional pre-defined messages under field names
     *
     * @param array<string,string> $errors
     */
    public function __construct(
        private readonly string $messageKey,
        ?Throwable $previous = null,
        private readonly array $errors = [],
    ) {
        parent::__construct($messageKey, 0, $previous);
    }

    /**
     * Handles the messageKey value in the editor configuration
     */
    public function messageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * Returns localized errors for individual fields
     *
     * @return array<string,string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
