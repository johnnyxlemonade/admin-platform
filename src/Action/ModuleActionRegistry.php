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

namespace Lemonade\Admin\Action;

use InvalidArgumentException;

/**
 * Stores the actions available for individual modules
 */
final class ModuleActionRegistry
{
    /** @var array<string, array<string, array{definition:ModuleActionDefinition,handlerServiceId:string}>> */
    private array $actions = [];

    /**
     * Registers a module action under a unique, secure URL key
     */
    public function register(string $moduleCode, ModuleActionDefinition $definition, string $handlerServiceId): void
    {
        $key = $definition->key();
        if (preg_match('/^[a-z][a-z0-9-]*$/', $key) !== 1 || isset($this->actions[$moduleCode][$key])) {
            throw new InvalidArgumentException('Module action key must be unique and URL-safe.');
        }
        $this->actions[$moduleCode][$key] = [
            'definition' => $definition,
            'handlerServiceId' => $handlerServiceId,
        ];
    }

    /**
     * Determines whether the module provides an action with the requested key
     */
    public function has(string $moduleCode, string $key): bool
    {
        return isset($this->actions[$moduleCode][$key]);
    }

    /**
     * Returns the registered action definition and the associated service ID
     *
     * @return array{definition:ModuleActionDefinition,handlerServiceId:string}
     */
    public function action(string $moduleCode, string $key): array
    {
        return $this->actions[$moduleCode][$key];
    }
}
