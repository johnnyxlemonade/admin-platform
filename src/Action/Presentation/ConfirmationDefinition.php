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
 * Nastavuje potvrzeni zobrazene pred spustenim akce
 */
final readonly class ConfirmationDefinition
{
    /**
     * Vytvori potvrzeni s textem a volitelnym nadpisem
     */
    public function __construct(
        private string $messageKey,
        private ?string $titleKey = null,
    ) {}

    /**
     * Vrati klic textu potvrzeni
     */
    public function messageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * Vrati klic nadpisu potvrzeni pokud je nastaveny
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }
}
