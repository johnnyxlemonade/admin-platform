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

namespace Lemonade\Admin\Action\Presentation;

/**
 * Configures the confirmation displayed before an action is executed
 */
final readonly class ConfirmationDefinition
{
    /**
     * Creates a confirmation with text and an optional title
     */
    public function __construct(
        private string $messageKey,
        private ?string $titleKey = null,
    ) {}

    /**
     * Returns the confirmation text key
     */
    public function messageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * Returns the confirmation title key if it is set
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }
}
