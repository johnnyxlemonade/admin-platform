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
use Lemonade\Admin\Module\Contract\AdminModuleDefinitionInterface;

/**
 * Stores the audit event presentation and module
 */
final class AuditEventPresentationRegistry
{
    /** @var array<string, AuditEventPresentation> */
    private array $presentations = [];

    /** @var array<string, AuditModulePresentation> */
    private array $modulePresentations = [];

    /**
     * Registers an audit event presentation under its code
     */
    public function register(AuditEventPresentation $presentation): void
    {
        $eventCode = $presentation->eventCode();
        if (isset($this->presentations[$eventCode])) {
            throw new InvalidArgumentException(sprintf('Audit event presentation "%s" is already registered.', $eventCode));
        }

        $this->presentations[$eventCode] = $presentation;
    }

    /**
     * Registers an administrative module's audit identity and event presentation
     */
    public function registerModuleDefinition(AdminModuleDefinitionInterface $definition): void
    {
        $moduleCode = $definition->code();
        $metadata = $definition->adminMetadata();
        $this->registerModule(new AuditModulePresentation(
            moduleCode: $moduleCode,
            nameKey: $metadata->nameKey(),
            icon: $metadata->icon(),
            name: $metadata->name(),
        ));

        foreach ($definition->auditEventDefinitions() as $eventDefinition) {
            $this->register(new AuditEventPresentation(
                eventCode: $moduleCode . '.' . $eventDefinition->suffix,
                translationKey: $eventDefinition->translationKey,
                icon: $eventDefinition->icon,
            ));
        }
    }

    /**
     * Returns the audit event presentation if it is registered
     */
    public function presentation(string $eventCode): AuditEventPresentation|null
    {
        return $this->presentations[$eventCode] ?? null;
    }

    /**
     * Registers a module's presentation under its code
     */
    public function registerModule(AuditModulePresentation $presentation): void
    {
        $moduleCode = $presentation->moduleCode();
        if (isset($this->modulePresentations[$moduleCode])) {
            throw new InvalidArgumentException(sprintf('Audit module presentation "%s" is already registered.', $moduleCode));
        }

        $this->modulePresentations[$moduleCode] = $presentation;
    }

    /**
     * Returns the module presentation if it is registered
     */
    public function modulePresentation(string $moduleCode): AuditModulePresentation|null
    {
        return $this->modulePresentations[$moduleCode] ?? null;
    }
}
