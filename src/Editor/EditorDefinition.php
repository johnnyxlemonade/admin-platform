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

namespace Lemonade\Admin\Editor;

use InvalidArgumentException;

/**
 * Describes the immutable editor configuration
 */
final readonly class EditorDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     * @param list<EditorFieldDefinition> $fields
     */
    public function __construct(
        private string $loadPermission,
        private string $savePermission,
        private string $createPermission,
        private array $fields,
    ) {
        $this->assertNonEmpty($loadPermission, 'Editor load permission');
        $this->assertNonEmpty($savePermission, 'Editor save permission');
        $this->assertNonEmpty($createPermission, 'Editor create permission');
        $this->assertList($fields, 'Editor fields');

        $fieldNames = [];
        foreach ($fields as $field) {
            if (!$field instanceof EditorFieldDefinition) {
                throw new InvalidArgumentException('Editor fields must contain EditorFieldDefinition instances.');
            }
            if (isset($fieldNames[$field->name()])) {
                throw new InvalidArgumentException('Editor field names must be unique.');
            }

            $fieldNames[$field->name()] = true;
        }
    }

    /**
     * Processes the loadpermission value in the editor configuration
     */
    public function loadPermission(): string
    {
        return $this->loadPermission;
    }

    /**
     * Processes the savepermission value in the editor configuration
     */
    public function savePermission(): string
    {
        return $this->savePermission;
    }

    /**
     * Processes the `createpermission` value in the editor configuration
     */
    public function createPermission(): string
    {
        return $this->createPermission;
    }

    /**
     * Processes the `fields` value in the editor configuration
     * @return list<EditorFieldDefinition>
     */
    public function fields(): array
    {
        return $this->fields;
    }

    /**
     * Processes the value of the field in the editor configuration
     */
    public function field(string $name): ?EditorFieldDefinition
    {
        foreach ($this->fields as $field) {
            if ($field->name() === $name) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Rejects an empty required value for the definition
     */
    private function assertNonEmpty(string $value, string $label): void
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException($label . ' must not be empty.');
        }
    }

    /**
     * Rejects a value that does not have a sequential list index
     * @param list<EditorFieldDefinition> $items
     */
    private function assertList(array $items, string $label): void
    {
        if (!array_is_list($items)) {
            throw new InvalidArgumentException($label . ' must be a list.');
        }
    }
}
