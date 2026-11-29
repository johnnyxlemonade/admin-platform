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

namespace Lemonade\Admin\Page;

/**
 * Registers index and full-page editor capabilities for the admin module
 */
final class ModulePageRegistry
{
    /** @var array<string, string> */
    private array $indexProviders = [];

    /** @var array<string, string> */
    private array $editorProviders = [];

    /** @var array<string, string> */
    private array $modalEditorProviders = [];

    /**
     * Registers the index page service ID under the module code
     */
    public function registerIndex(string $moduleCode, string $providerServiceId): void
    {
        $this->indexProviders[$moduleCode] = $providerServiceId;
    }

    /**
     * Determines whether the module has a registered index page
     */
    public function hasIndex(string $moduleCode): bool
    {
        return isset($this->indexProviders[$moduleCode]);
    }

    /**
     * Returns the index page service ID registered under the module code
     */
    public function indexProviderServiceId(string $moduleCode): string
    {
        return $this->indexProviders[$moduleCode];
    }

    /**
     * Registers the full-page editor service ID under the module code
     */
    public function registerEditor(string $moduleCode, string $providerServiceId): void
    {
        $this->editorProviders[$moduleCode] = $providerServiceId;
    }

    /**
     * Determines whether the module has a full-page editor registered
     */
    public function hasEditor(string $moduleCode): bool
    {
        return isset($this->editorProviders[$moduleCode]);
    }

    /**
     * Returns the service ID of the full-page editor registered under the module's code
     */
    public function editorProviderServiceId(string $moduleCode): string
    {
        return $this->editorProviders[$moduleCode];
    }

    /**
     * Registers the modal editor service ID under the module code
     */
    public function registerModalEditor(string $moduleCode, string $providerServiceId): void
    {
        $this->modalEditorProviders[$moduleCode] = $providerServiceId;
    }

    /**
     * Determines whether the module has a registered modal editor
     */
    public function hasModalEditor(string $moduleCode): bool
    {
        return isset($this->modalEditorProviders[$moduleCode]);
    }

    /**
     * Returns the service ID of the modal editor registered under the module's code
     */
    public function modalEditorProviderServiceId(string $moduleCode): string
    {
        return $this->modalEditorProviders[$moduleCode];
    }
}
