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
use Lemonade\Admin\Select\StaticSelectOptionSource;

/**
 * Describes an immutable editor field configuration
 */
final readonly class EditorFieldDefinition
{
    /**
     * Sets dependencies and validates input values for the object
     */
    public function __construct(
        private string $name,
        private string $type,
        private bool $readOnly,
        private ?string $permission,
        private ?StaticSelectOptionSource $optionSource = null,
    ) {
        $this->assertNonEmpty($name, 'Field name');
        $this->assertNonEmpty($type, 'Field type');
        if ($permission !== null) {
            $this->assertNonEmpty($permission, 'Field permission');
        }

        if ($type === 'select' && $optionSource === null) {
            throw new InvalidArgumentException('Select fields must define an option source.');
        }

        if ($type !== 'select' && $optionSource !== null) {
            throw new InvalidArgumentException('Only select fields may define an option source.');
        }
    }

    /**
     * Processes the value of the "name" field in the editor configuration
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Handles the value of the type in the editor configuration
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * Handles the `readonly` value in the editor configuration
     */
    public function readOnly(): bool
    {
        return $this->readOnly;
    }

    /**
     * Handles the permission value in the editor configuration
     */
    public function permission(): ?string
    {
        return $this->permission;
    }

    /**
     * Handles the optionsource value in the editor configuration
     */
    public function optionSource(): ?StaticSelectOptionSource
    {
        return $this->optionSource;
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
}
