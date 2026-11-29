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

namespace Lemonade\Admin\System\Roles\Editor;

use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Validation\ValidationSchema;

/**
 * Constructs the input validation schema for creating and updating an editor role
 */
final readonly class RolesEditorValidationSchema
{
    /**
     * Sets the translations for editor validation messages
     */
    public function __construct(private readonly TranslatorInterface $translator) {}

    /**
     * Constructs the schema, including the code for the new role
     */
    public function forCreate(): ValidationSchema
    {
        return $this->schema(true);
    }

    /**
     * Constructs a schema without immutable code for existing roles
     */
    public function forUpdate(): ValidationSchema
    {
        return $this->schema(false);
    }

    /**
     * Constructs a common validation schema with an optional code field
     */
    private function schema(bool $create): ValidationSchema
    {
        $schema = ValidationSchema::create();
        if ($create) {
            $schema->field('code', $this->translator->get('roles.fields.code'))
                ->required($this->translator->get('roles.validation.code_required'))
                ->maxLength(100, $this->translator->get('roles.validation.code_invalid'));
        }

        return $schema
            ->field('name', $this->translator->get('roles.fields.name'))
                ->required($this->translator->get('roles.validation.name_required'))
                ->maxLength(150, $this->translator->get('roles.validation.name_invalid'))
            ->field('description', $this->translator->get('roles.fields.description'))
                ->maxLength(65535, $this->translator->get('roles.validation.description_invalid'))
            ->field('permissions', $this->translator->get('roles.fields.permissions'))
                ->custom('system_roles_permissions', message: $this->translator->get('roles.validation.permissions'))
            ->end();
    }
}
