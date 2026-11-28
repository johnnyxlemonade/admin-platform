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

namespace Lemonade\Admin\Editor\AdminEditor\Action;

/**
 * Popisuje nemennou konfiguraci admineditorsavebar
 */
final readonly class AdminEditorSaveBarDefinition
{
    /**
     * Nastavuje zavislosti a overuje vstupni hodnoty objektu
     */
    public function __construct(
        private AdminEditorActionDefinition $primaryAction,
        private ?AdminEditorActionDefinition $secondaryAction = null,
        private ?string $title = null,
        private ?string $description = null,
        private ?string $titleKey = null,
        private ?string $descriptionKey = null,
    ) {}

    /**
     * Zpracovava hodnotu primaryaction v konfiguraci editoru
     */
    public function primaryAction(): AdminEditorActionDefinition
    {
        return $this->primaryAction;
    }

    /**
     * Zpracovava hodnotu secondaryaction v konfiguraci editoru
     */
    public function secondaryAction(): ?AdminEditorActionDefinition
    {
        return $this->secondaryAction;
    }

    /**
     * Zpracovava hodnotu title v konfiguraci editoru
     */
    public function title(): ?string
    {
        return $this->title;
    }

    /**
     * Zpracovava hodnotu description v konfiguraci editoru
     */
    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * Zpracovava hodnotu titlekey v konfiguraci editoru
     */
    public function titleKey(): ?string
    {
        return $this->titleKey;
    }

    /**
     * Zpracovava hodnotu descriptionkey v konfiguraci editoru
     */
    public function descriptionKey(): ?string
    {
        return $this->descriptionKey;
    }
}
